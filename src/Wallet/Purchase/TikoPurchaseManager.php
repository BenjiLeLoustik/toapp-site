<?php

declare(strict_types=1);

namespace App\Wallet\Purchase;

use App\Entity\TikoPurchase;
use App\Entity\User;
use App\Entity\WalletTransaction;
use App\Notification\NotificationManager;
use App\Payment\Enum\PaymentMode;
use App\Payment\StripeClient;
use App\Repository\TikoPackRepository;
use App\Repository\TikoPurchaseRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoFormatter;
use App\Wallet\WalletManager;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use NeoPHP\Component\Logger\Contract\LoggerInterface;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class TikoPurchaseManager
{
    public const REFERENCE_PATTERN = 'T-[0-9A-F]{10}';

    private const REFERENCE = 'T-%s';

    private const SESSION_MINUTES = 35;

    private const CHECK_AFTER = '-10 minutes';

    private const CHECK_UNTIL = '-3 days';

    private const BATCH = 50;

    private const FEE_FAILURES = 3;

    public const COMPLETED_EVENTS = ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TikoPurchaseRepository $purchases,
        private TikoPackRepository $packs,
        private ShopSettingsManager $settings,
        private WalletManager $wallets,
        private TikoFormatter $formatter,
        private StripeClient $stripe,
        private ShopPayment $payment,
        private NotificationManager $notifications,
        private RoutingManagerInterface $routing,
        private TranslationManagerInterface $translator,
        private WebsiteContext $website,
        private LoggerInterface $logger,
    ) {
    }

    public function start(User $user, int $packId, int $expectedPrice): string
    {
        $pack = $this->packs->find($packId);

        if (!$this->settings->isOpen() || $pack === null || !$pack->isEnabled()) {
            throw new NotFoundException('tiko_pack.unavailable');
        }

        if ($pack->getPrice() !== $expectedPrice) {
            throw new BadRequestException('shop.price_changed');
        }

        if (!$this->payment->isAvailable()) {
            throw new BadRequestException('shop.payment_unavailable');
        }

        $purchase = new TikoPurchase(
            sprintf(self::REFERENCE, $this->wallets->reference()),
            $user,
            $pack->getTikos(),
            $pack->getPrice(),
            TikoFormatter::VALUE_CURRENCY,
            $this->payment->isLive(),
        );
        $this->purchases->save($purchase, true);

        try {
            $session = $this->stripe->createSession($this->mode($purchase), $this->parameters($purchase), $purchase->getReference());

            if (!is_string($session['id'] ?? null) || !is_string($session['url'] ?? null)) {
                throw new RuntimeException('shop.payment_unavailable');
            }
        } catch (AppException $exception) {
            $this->purchases->save($purchase->markExpired(), true);

            throw $exception;
        }

        $this->purchases->save($purchase->setSessionId($session['id']), true);

        return $session['url'];
    }

    public function find(User $user, string $reference): TikoPurchase
    {
        return $this->purchases->findOneForUser($reference, $user) ?? throw new NotFoundException('shop.purchase_not_found');
    }

    public function refresh(TikoPurchase $purchase): void
    {
        if ($purchase->isPending() && $purchase->getSessionId() !== null) {
            $this->synchronize($purchase, $this->stripe->session($this->mode($purchase), $purchase->getSessionId()));
        }
    }

    public function handle(array $event): void
    {
        $session = $event['data']['object'] ?? null;

        if (!in_array($event['type'] ?? '', self::COMPLETED_EVENTS, true) || !is_array($session)) {
            return;
        }

        $purchase = $this->purchases->findOneByReference((string) ($session['client_reference_id'] ?? ''));

        if ($purchase !== null) {
            $this->synchronize($purchase, $session);
        }
    }

    public function locate(PaymentMode $mode, string $payment): ?TikoPurchase
    {
        $session = $this->stripe->findSession($mode, $payment);
        $purchase = $session === null ? null : $this->purchases->findOneByReference((string) ($session['client_reference_id'] ?? ''));

        if ($purchase !== null && !$purchase->isPaid()) {
            $this->synchronize($purchase, $session);
        }

        return $purchase;
    }

    public function checkPending(): void
    {
        $purchases = $this->purchases->findToCheck(
            new DateTimeImmutable(self::CHECK_UNTIL),
            new DateTimeImmutable(self::CHECK_AFTER),
            self::BATCH,
        );

        foreach ($purchases as $purchase) {
            try {
                $this->refresh($purchase);
            } catch (AppException) {
                continue;
            }
        }
    }

    public function updateFees(): void
    {
        $purchases = $this->purchases->findWithoutFee(self::BATCH);
        shuffle($purchases);
        $failures = 0;

        foreach ($purchases as $purchase) {
            if (!$this->stripe->isConfigured($this->mode($purchase))) {
                continue;
            }

            try {
                $fee = $this->stripe->paymentFee($this->mode($purchase), $purchase->getPaymentId());
            } catch (AppException) {
                if (++$failures >= self::FEE_FAILURES) {
                    return;
                }

                continue;
            }

            if ($fee !== null) {
                $this->purchases->saveFee($purchase, $fee);
            }
        }
    }

    public function close(User $user): void
    {
        foreach ($this->purchases->findPending($user) as $purchase) {
            try {
                $this->refresh($purchase);

                if ($purchase->isPending() && $purchase->getSessionId() !== null) {
                    $this->synchronize($purchase, $this->stripe->expireSession($this->mode($purchase), $purchase->getSessionId()));
                }
            } catch (AppException) {
                continue;
            }
        }
    }

    public function hasPurchases(User $user): bool
    {
        return $this->purchases->count(['user' => $user]) > 0;
    }

    private function mode(TikoPurchase $purchase): PaymentMode
    {
        return PaymentMode::of($purchase->isLive());
    }

    private function synchronize(TikoPurchase $purchase, array $session): void
    {
        if (($session['client_reference_id'] ?? null) !== $purchase->getReference()) {
            $this->logger->error(sprintf('The Stripe session does not belong to the purchase %s.', $purchase->getReference()));

            return;
        }

        if (($session['payment_status'] ?? null) === 'paid') {
            $this->complete($purchase, $session);

            return;
        }

        if (($session['status'] ?? null) === 'expired') {
            $this->entityManager->transactional(function () use ($purchase): void {
                $this->purchases->lock($purchase);

                if ($purchase->isPending()) {
                    $this->purchases->save($purchase->markExpired());
                }
            });
        }
    }

    private function complete(TikoPurchase $purchase, array $session): void
    {
        if (
            (int) ($session['amount_total'] ?? 0) !== $purchase->getPrice()
            || strtoupper((string) ($session['currency'] ?? '')) !== $purchase->getCurrency()
            || (bool) ($session['livemode'] ?? false) !== $purchase->isLive()
        ) {
            $this->logger->error(sprintf('The Stripe payment does not match the purchase %s, no Tikos were added.', $purchase->getReference()));

            return;
        }

        $transaction = $this->entityManager->transactional(function () use ($purchase, $session): ?WalletTransaction {
            $this->purchases->lock($purchase);

            if ($purchase->isPaid()) {
                return null;
            }

            $payment = $session['payment_intent'] ?? null;
            $transaction = $this->wallets->record(
                $purchase->getUser(),
                WalletTransactionType::Topup,
                $purchase->getTikos(),
                $purchase->getReference(),
            );
            $this->purchases->save($purchase->markPaid(is_string($payment) ? $payment : null));

            return $transaction;
        });

        if ($transaction !== null) {
            $this->notifications->walletChanged($transaction);
        }
    }

    private function parameters(TikoPurchase $purchase): array
    {
        $reference = ['reference' => $purchase->getReference()];

        return [
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'client_reference_id' => $purchase->getReference(),
            'customer_email' => $purchase->getUser()->getEmail(),
            'expires_at' => time() + self::SESSION_MINUTES * 60,
            'success_url' => $this->routing->generate('wallet_purchase_return', $reference, true),
            'cancel_url' => $this->routing->generate('wallet_purchase_cancel', $reference, true),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($purchase->getCurrency()),
                    'unit_amount' => $purchase->getPrice(),
                    'product_data' => [
                        'name' => $this->translator->translate('wallet.shop.product', [
                            'amount' => $this->formatter->format($purchase->getTikos(), trim: true),
                            'site' => $this->website->name(),
                        ]),
                    ],
                ],
            ]],
            'payment_intent_data' => ['metadata' => $reference],
        ];
    }
}
