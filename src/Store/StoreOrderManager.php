<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\StoreOrder;
use App\Entity\StoreOrderItem;
use App\Entity\User;
use App\Notification\NotificationManager;
use App\Repository\CartItemRepository;
use App\Repository\ProductVariantRepository;
use App\Repository\StoreOrderRepository;
use App\Repository\WalletRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Store\Coupon\StoreCouponManager;
use App\Store\Enum\StoreOrderStatus;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\WalletManager;
use Closure;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class StoreOrderManager
{
    public const REFERENCE_PATTERN = '[A-F0-9]{10}';

    private const PAYMENT = 'SO-%s';

    private const REFUND = 'SR-%s';

    private const SHORT_LENGTH = 100;

    private const COMMENT_LENGTH = 500;

    private const NOTE_LENGTH = 1000;

    private const CONTENT_LENGTH = 5000;

    private const TRACKING_PATTERN = '~^https?://[^\s<>"]{4,480}$~i';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private StoreOrderRepository $orders,
        private CartItemRepository $cartItems,
        private ProductVariantRepository $variants,
        private WalletRepository $walletLocks,
        private WalletManager $wallets,
        private CartManager $cart,
        private ShippingAddressManager $addresses,
        private ShippingCalculator $shipping,
        private StoreSettings $settings,
        private StoreCouponManager $coupons,
        private NotificationManager $notifications,
    ) {
    }

    public function find(int $id): StoreOrder
    {
        return $this->orders->find($id) ?? throw new NotFoundException('store.order_not_found');
    }

    public function findForUser(User $user, string $reference): StoreOrder
    {
        return $this->orders->findOneBy(['reference' => $reference, 'user' => $user]) ?? throw new NotFoundException('store.order_not_found');
    }

    public function summary(User $user, ?string $code = null): array
    {
        $cart = $this->cart->view($user);
        $coupon = $this->coupons->evaluate($code, $user, $cart);
        $address = $this->addresses->get($user);
        $quote = null;
        $error = null;

        if ($cart['physical'] && $address !== null) {
            try {
                $quote = $this->shipping->quote($address, $cart['weight'], $cart['physicalTotal']);
            } catch (AppException $exception) {
                $error = $exception;
            }
        }

        if ($quote !== null && $coupon['shipping']) {
            $quote = [...$quote, 'price' => 0, 'missing' => 0];
        }

        return [
            'cart' => $cart,
            'coupon' => $coupon,
            'address' => $address,
            'quote' => $quote,
            'error' => $error,
            'total' => $cart['total'] - $coupon['discount'] + ($quote['price'] ?? 0),
        ];
    }

    public function place(User $user, int $expectedTotal, string $comment, ?string $code = null): StoreOrder
    {
        $order = $this->entityManager->transactional(function () use ($user, $expectedTotal, $comment, $code): StoreOrder {
            $this->walletLocks->lockUser($user);
            $this->coupons->lock($code);

            if (!$this->settings->isVisible()) {
                throw new BadRequestException('store.closed');
            }

            $items = $this->cartItems->findForUser($user);
            $this->variants->lock(array_map(static fn ($item): int => (int) $item->getVariant()->getId(), $items));

            foreach ($items as $item) {
                $this->entityManager->refresh($item);
                $this->entityManager->refresh($item->getVariant()->getProduct());
            }

            $summary = $this->summary($user, $code);
            $cart = $summary['cart'];

            if ($cart['lines'] === []) {
                throw new BadRequestException('store.cart_empty');
            }

            if (!$cart['valid']) {
                throw new BadRequestException('store.cart_changed');
            }

            if ($summary['error'] !== null) {
                throw $summary['error'];
            }

            if ($cart['physical'] && $summary['quote'] === null) {
                throw new BadRequestException('store.address_missing');
            }

            if ($summary['coupon']['error'] !== null) {
                throw $summary['coupon']['error'];
            }

            if ($summary['total'] !== $expectedTotal) {
                throw new BadRequestException('store.price_changed');
            }

            $order = (new StoreOrder($this->wallets->reference(), $user))->setComment($this->text($comment, self::COMMENT_LENGTH));

            foreach ($cart['lines'] as $line) {
                $order->addItem(new StoreOrderItem($line['variant'], $line['quantity']));
            }

            if ($summary['coupon']['coupon'] !== null) {
                $order->applyCoupon($summary['coupon']['coupon'], $summary['coupon']['discount']);
            }

            if ($cart['physical']) {
                $zone = $summary['quote']['zone'];
                $order
                    ->setRecipient($summary['address'])
                    ->setShipping($zone->getName(), $zone->getDelay(), $summary['quote']['price']);
            }

            if ($order->getTotal() > 0) {
                $this->wallets->record($user, WalletTransactionType::Order, -$order->getTotal(), sprintf(self::PAYMENT, $order->getReference()));
            }

            $this->orders->save($order, true);

            foreach ($cart['lines'] as $line) {
                $this->variants->moveStock($line['variant'], -$line['quantity']);
                $this->cartItems->delete($line['item']);
            }

            $this->entityManager->flush();

            return $order;
        });

        $this->notifications->storeOrderPlaced($order);

        return $order;
    }

    public function cancelOwn(StoreOrder $order): void
    {
        $this->change($order, function () use ($order): void {
            if (!$order->isPending()) {
                throw new BadRequestException('store.not_cancellable');
            }

            $this->refund($order, null, true);
        });
    }

    public function cancel(StoreOrder $order, string $note, bool $restock): void
    {
        $note = $this->text($note, self::NOTE_LENGTH) ?? throw new BadRequestException('store.note_required');

        $this->change($order, function () use ($order, $note, $restock): void {
            if ($order->isCancelled()) {
                throw new BadRequestException('store.already_cancelled');
            }

            $this->refund($order, $note, $restock);
        });
        $this->notifications->storeOrderChanged($order, 'store_order_cancelled');
    }

    public function prepare(StoreOrder $order): void
    {
        $this->change($order, function () use ($order): void {
            $this->assertStatus($order, StoreOrderStatus::Pending);
            $this->orders->save($order->markPreparing(), true);
        });
        $this->notifications->storeOrderChanged($order, 'store_order_preparing');
    }

    public function ship(StoreOrder $order, string $carrier, string $number, string $url): void
    {
        $url = trim($url);

        if ($url !== '' && preg_match(self::TRACKING_PATTERN, $url) !== 1) {
            throw new BadRequestException('store.tracking_url');
        }

        $first = $this->change($order, function () use ($order, $carrier, $number, $url): bool {
            $this->assertStatus($order, StoreOrderStatus::Preparing, StoreOrderStatus::Shipped);

            if (!$order->hasPhysical()) {
                throw new BadRequestException('store.nothing_to_ship');
            }

            $first = !$order->isShipped();
            $this->orders->save($order->markShipped(
                $this->text($carrier, self::SHORT_LENGTH),
                $this->text($number, self::SHORT_LENGTH),
                $url === '' ? null : $url,
            ), true);

            return $first;
        });

        $this->notifications->storeOrderChanged($order, $first ? 'store_order_shipped' : 'store_order_tracking');
    }

    public function sendContent(StoreOrder $order, string $content): void
    {
        $content = $this->text($content, self::CONTENT_LENGTH) ?? throw new BadRequestException('store.content_required');

        $this->change($order, function () use ($order, $content): void {
            if ($order->isCancelled() || $order->isPending() || !$order->hasDigital()) {
                throw new BadRequestException('store.status_changed');
            }

            $order->sendContent($content);

            if (!$order->hasPhysical() && !$order->isDelivered()) {
                $this->release($order->markDelivered());
            }

            $this->orders->save($order, true);
        });
        $this->notifications->storeOrderChanged($order, 'store_order_content');
    }

    public function deliver(StoreOrder $order): void
    {
        $this->change($order, function () use ($order): void {
            $this->assertStatus($order, StoreOrderStatus::Preparing, StoreOrderStatus::Shipped);

            if ($order->isContentMissing()) {
                throw new BadRequestException('store.content_missing');
            }

            $this->orders->save($this->release($order->markDelivered()), true);
        });
        $this->notifications->storeOrderChanged($order, 'store_order_delivered');
    }

    public function closeAccount(User $user, string $name): void
    {
        $this->cart->clear($user);
        $this->addresses->forget($user);

        foreach ($this->orders->findBy(['user' => $user]) as $order) {
            if ($order->isPending()) {
                $this->cancelOwn($order);
            }

            if ($order->isCancelled() || $order->isDelivered()) {
                $this->orders->save($order->forgetRecipient($name), true);
            }
        }
    }

    public function hasOrders(User $user): bool
    {
        return $this->orders->count(['user' => $user]) > 0;
    }

    private function change(StoreOrder $order, Closure $action): mixed
    {
        return $this->entityManager->transactional(function () use ($order, $action): mixed {
            $this->walletLocks->lockUser($order->getUser());
            $this->orders->lock($order);

            return $action();
        });
    }

    private function refund(StoreOrder $order, ?string $note, bool $restock): void
    {
        if ($restock) {
            $lines = array_filter(iterator_to_array($order->getItems(), false), static fn (StoreOrderItem $item): bool => $item->getVariant() !== null);
            $this->variants->lock(array_map(static fn (StoreOrderItem $item): int => (int) $item->getVariant()->getId(), $lines));

            foreach ($lines as $item) {
                $this->variants->moveStock($item->getVariant(), $item->getQuantity());
            }
        }

        if ($order->getTotal() > 0) {
            $this->wallets->record($order->getUser(), WalletTransactionType::OrderRefund, $order->getTotal(), sprintf(self::REFUND, $order->getReference()));
        }

        $this->orders->save($this->release($order->markCancelled($note)), true);
    }

    private function release(StoreOrder $order): StoreOrder
    {
        $user = $order->getUser();

        return $user->isDeleted() ? $order->forgetRecipient($user->getFullName()) : $order;
    }

    private function assertStatus(StoreOrder $order, StoreOrderStatus ...$expected): void
    {
        if (!in_array($order->getStatus(), $expected, true)) {
            throw new BadRequestException('store.status_changed');
        }
    }

    private function text(string $value, int $length): ?string
    {
        $value = mb_substr(trim($value), 0, $length);

        return $value === '' ? null : $value;
    }
}
