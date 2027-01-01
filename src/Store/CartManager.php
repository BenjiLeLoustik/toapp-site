<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\CartItem;
use App\Entity\ProductVariant;
use App\Entity\User;
use App\Repository\CartItemRepository;
use App\Repository\ProductVariantRepository;
use App\Repository\WalletRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class CartManager
{
    public const MAX_QUANTITY = 20;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private CartItemRepository $items,
        private ProductVariantRepository $variants,
        private WalletRepository $wallets,
        private StoreSettings $settings,
    ) {
    }

    public function quantity(User $user): int
    {
        return $this->items->quantity($user);
    }

    public function view(User $user): array
    {
        $items = $this->items->findForUser($user);
        $ordered = [];

        foreach ($items as $item) {
            $id = $item->getVariant()->getProduct()->getId();
            $ordered[$id] = ($ordered[$id] ?? 0) + $item->getQuantity();
        }

        $cart = ['lines' => [], 'quantity' => 0, 'total' => 0, 'physicalTotal' => 0, 'weight' => 0, 'physical' => false, 'digital' => false, 'valid' => $items !== []];

        foreach ($items as $item) {
            $variant = $item->getVariant();
            $product = $variant->getProduct();
            $quantity = $item->getQuantity();
            $problem = $this->problem($variant, $quantity, $ordered[$product->getId()]);
            $total = $variant->getFinalPrice() * $quantity;
            $cart['lines'][] = [
                'item' => $item,
                'variant' => $variant,
                'product' => $product,
                'quantity' => $quantity,
                'price' => $variant->getFinalPrice(),
                'original' => $variant->isDiscounted() ? $variant->getBasePrice() : null,
                'total' => $total,
                'limit' => $this->limit($variant),
                'problem' => $problem,
            ];
            $cart['quantity'] += $quantity;
            $cart['total'] += $total;
            $cart['weight'] += $variant->getFinalWeight() * $quantity;
            $cart['physicalTotal'] += $product->isPhysical() ? $total : 0;
            $cart['physical'] = $cart['physical'] || $product->isPhysical();
            $cart['digital'] = $cart['digital'] || !$product->isPhysical();
            $cart['valid'] = $cart['valid'] && $problem === null;
        }

        return $cart;
    }

    public function add(User $user, int $variantId, int $quantity): void
    {
        $this->entityManager->transactional(function () use ($user, $variantId, $quantity): void {
            $this->wallets->lockUser($user);
            $variant = $this->variants->find($variantId);

            if ($variant === null || !$this->settings->isVisible() || !$variant->isEnabled() || !$variant->getProduct()->isEnabled()) {
                throw new BadRequestException('store.unavailable');
            }

            $current = 0;
            $ordered = 0;
            $item = null;

            foreach ($this->items->findForUser($user) as $row) {
                if ($row->getVariant()->getId() === $variant->getId()) {
                    $item = $row;
                    $current = $row->getQuantity();
                }

                if ($row->getVariant()->getProduct()->getId() === $variant->getProduct()->getId()) {
                    $ordered += $row->getQuantity();
                }
            }

            $quantity = max(1, $quantity);
            $this->assertAvailable($variant, $current + $quantity, $ordered + $quantity);
            $this->items->save(($item ?? new CartItem($user, $variant))->setQuantity($current + $quantity), true);
        });
    }

    public function update(User $user, int $id, int $quantity): void
    {
        $item = $this->find($user, $id);

        if ($quantity < 1) {
            $this->items->delete($item, true);

            return;
        }

        $this->items->save($item->setQuantity(min($quantity, $this->limit($item->getVariant()) ?: 1)), true);
    }

    public function remove(User $user, int $id): void
    {
        $this->items->delete($this->find($user, $id), true);
    }

    public function clear(User $user): void
    {
        foreach ($this->items->findForUser($user) as $item) {
            $this->items->delete($item);
        }

        $this->entityManager->flush();
    }

    public function limit(ProductVariant $variant): int
    {
        return max(0, min(
            self::MAX_QUANTITY,
            $variant->getStock() ?? self::MAX_QUANTITY,
            $variant->getProduct()->getMaxPerOrder() ?? self::MAX_QUANTITY,
        ));
    }

    private function find(User $user, int $id): CartItem
    {
        return $this->items->findOneBy(['id' => $id, 'user' => $user]) ?? throw new NotFoundException('store.cart_item_not_found');
    }

    private function assertAvailable(ProductVariant $variant, int $quantity, int $ordered): void
    {
        $problem = $this->problem($variant, $quantity, $ordered);

        if ($problem !== null) {
            throw new BadRequestException('store.' . $problem['key'], $problem['values']);
        }
    }

    private function problem(ProductVariant $variant, int $quantity, int $ordered): ?array
    {
        $product = $variant->getProduct();
        $max = $product->getMaxPerOrder() ?? self::MAX_QUANTITY;

        return match (true) {
            !$variant->isEnabled(), !$product->isEnabled() => ['key' => 'unavailable', 'values' => []],
            !$variant->isInStock() => ['key' => 'out_of_stock', 'values' => []],
            !$variant->isInStock($quantity) => ['key' => 'low_stock', 'values' => ['count' => $variant->getStock()]],
            $ordered > $max || $quantity > self::MAX_QUANTITY => ['key' => 'too_many', 'values' => ['count' => min($max, self::MAX_QUANTITY)]],
            default => null,
        };
    }
}
