<?php

declare(strict_types=1);

namespace App\Store\Coupon;

use App\Entity\Product;
use App\Entity\StoreCoupon;
use App\Entity\User;
use App\Helper\MoneyHelper;
use App\Repository\ProductRepository;
use App\Repository\StoreCouponRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Store\Coupon\Enum\StoreCouponState;
use App\Store\Coupon\Enum\StoreCouponType;
use App\Store\Discount\DiscountEditor;
use App\Store\Discount\DiscountPeriod;
use App\Wallet\TikoFormatter;
use DateTimeImmutable;

class StoreCouponManager
{
    public const ALL = 'all';

    public const SELECTION = 'selection';

    public function __construct(
        private StoreCouponRepository $coupons,
        private ProductRepository $products,
        private DiscountEditor $discounts,
        private DiscountPeriod $period,
        private TikoFormatter $formatter,
    ) {
    }

    public function find(int $id): StoreCoupon
    {
        return $this->coupons->find($id) ?? throw new NotFoundException('store.coupon_not_found');
    }

    public function targets(): array
    {
        $targets = [];

        foreach ($this->products->findBy([], ['id' => 'DESC']) as $product) {
            $targets[StoreCoupon::productTarget($product)] = $product->getName();

            foreach ($product->getVariants() as $variant) {
                if ($variant->getLabel() !== '') {
                    $targets[StoreCoupon::variantTarget($variant)] = $product->getName() . ' · ' . $variant->getLabel();
                }
            }
        }

        return $targets;
    }

    public function data(StoreCoupon $coupon): array
    {
        $type = $coupon->getType()->discount();

        return [
            'code' => $coupon->getCode(),
            'type' => $coupon->getType()->value,
            'discountValue' => $type === null ? null : $this->discounts->value($type, (int) $coupon->getDiscountValue()),
            'scope' => $coupon->getTargets() === null ? self::ALL : self::SELECTION,
            'targets' => $coupon->getTargets() ?? [],
            'minimumAmount' => $coupon->getMinimumAmount() === null ? null : (float) MoneyHelper::fromMinor($coupon->getMinimumAmount(), TikoFormatter::DECIMALS),
            'startsAt' => $this->period->display($coupon->getStartsAt()),
            'expiresAt' => $this->period->display($coupon->getExpiresAt()),
            'maxUses' => $coupon->getMaxUses(),
            'maxPerUser' => $coupon->getMaxPerUser(),
            'combinable' => $coupon->isCombinable(),
            'enabled' => $coupon->isEnabled(),
        ];
    }

    public function save(StoreCoupon $coupon, array $data): array
    {
        $type = StoreCouponType::from((string) $data['type']);
        $discount = $type->discount();
        $known = $this->coupons->findByCode((string) $data['code']);
        $selection = $data['scope'] === self::SELECTION;
        $targets = array_values((array) ($data['targets'] ?? []));
        $errors = array_filter([
            'code' => $known !== null && $known !== $coupon ? 'admin.coupon_exists' : null,
            'discountValue' => $discount === null ? null : $this->discounts->valueError($discount, $data['discountValue'] ?? null),
            'targets' => $selection && $targets === [] ? 'admin.coupon_targets' : null,
            'expiresAt' => $this->period->isReversed($data['startsAt'] ?? null, $data['expiresAt'] ?? null) ? 'admin.discount_end' : null,
        ]);

        if ($errors !== []) {
            return $errors;
        }

        $minimum = $data['minimumAmount'] ?? null;

        $this->coupons->save(
            $coupon
                ->setCode((string) $data['code'])
                ->setDiscount($type, $discount === null ? null : $this->discounts->minor($discount, $data['discountValue']))
                ->setTargets($selection ? $targets : null)
                ->setMinimumAmount($minimum === null || (float) $minimum <= 0 ? null : MoneyHelper::toMinor($minimum, TikoFormatter::DECIMALS))
                ->setPeriod($this->period->start($data['startsAt'] ?? null), $this->period->end($data['expiresAt'] ?? null))
                ->setLimits($this->integer($data['maxUses'] ?? null), $this->integer($data['maxPerUser'] ?? null))
                ->setCombinable((bool) $data['combinable'])
                ->setEnabled((bool) $data['enabled']),
            true,
        );

        return [];
    }

    public function toggle(StoreCoupon $coupon, bool $enabled): void
    {
        $this->coupons->save($coupon->setEnabled($enabled), true);
    }

    public function delete(StoreCoupon $coupon): void
    {
        $this->coupons->delete($coupon, true);
    }

    public function overview(array $coupons): array
    {
        $uses = $this->coupons->uses($coupons);

        return array_map(fn (StoreCoupon $coupon): array => [
            'coupon' => $coupon,
            'uses' => $uses[$coupon->getId()] ?? 0,
            'state' => $this->state($coupon, $uses[$coupon->getId()] ?? 0),
        ], $coupons);
    }

    public function forVariants(Product $product): array
    {
        $coupons = array_filter($this->coupons->findBy(['enabled' => true], ['code' => 'ASC']), static fn (StoreCoupon $coupon): bool => $coupon->getTargets() !== null);
        $rows = [];

        foreach ($product->getVariants() as $variant) {
            $rows[$variant->getId()] = array_values(array_filter($coupons, static fn (StoreCoupon $coupon): bool => $coupon->covers($variant)));
        }

        return $rows;
    }

    public function lock(?string $code): void
    {
        if ($code !== null) {
            $this->coupons->lock($code);
        }
    }

    public function evaluate(?string $code, User $user, array $cart): array
    {
        $result = ['code' => null, 'coupon' => null, 'discount' => 0, 'shipping' => false, 'error' => null];

        if ($code === null || $cart['lines'] === []) {
            return $result;
        }

        try {
            $coupon = $this->resolve($code, $user);
            $eligible = $this->eligible($coupon, $cart);
        } catch (AppException $exception) {
            return [...$result, 'error' => $exception];
        }

        return [
            ...$result,
            'code' => $coupon->getCode(),
            'coupon' => $coupon,
            'discount' => $coupon->getType()->discount()?->reduction($eligible, (int) $coupon->getDiscountValue()) ?? 0,
            'shipping' => $coupon->getType() === StoreCouponType::Shipping,
        ];
    }

    private function resolve(string $code, User $user): StoreCoupon
    {
        $coupon = $this->coupons->findByCode($code) ?? throw new BadRequestException('store.coupon_invalid');
        $state = $this->state($coupon, $this->coupons->uses([$coupon])[$coupon->getId()] ?? 0);

        if ($state !== StoreCouponState::Active) {
            throw new BadRequestException(match ($state) {
                StoreCouponState::Expired => 'store.coupon_expired',
                StoreCouponState::Exhausted => 'store.coupon_exhausted',
                default => 'store.coupon_invalid',
            });
        }

        if ($coupon->getMaxPerUser() !== null && ($this->coupons->uses([$coupon], $user)[$coupon->getId()] ?? 0) >= $coupon->getMaxPerUser()) {
            throw new BadRequestException('store.coupon_used');
        }

        return $coupon;
    }

    private function eligible(StoreCoupon $coupon, array $cart): int
    {
        if ($coupon->getMinimumAmount() !== null && $cart['total'] < $coupon->getMinimumAmount()) {
            throw new BadRequestException('store.coupon_minimum', ['amount' => $this->formatter->format($coupon->getMinimumAmount())]);
        }

        $covered = array_filter($cart['lines'], static fn (array $line): bool => $coupon->covers($line['variant']));

        if ($covered === []) {
            throw new BadRequestException('store.coupon_not_eligible');
        }

        if ($coupon->getType() === StoreCouponType::Shipping && !$cart['physical']) {
            throw new BadRequestException('store.coupon_no_shipping');
        }

        $lines = $coupon->isCombinable() ? $covered : array_filter($covered, static fn (array $line): bool => !$line['variant']->isDiscounted());

        if ($lines === []) {
            throw new BadRequestException('store.coupon_discounted');
        }

        return array_sum(array_column($lines, 'total'));
    }

    private function state(StoreCoupon $coupon, int $uses): StoreCouponState
    {
        $now = new DateTimeImmutable();

        return match (true) {
            !$coupon->isEnabled() => StoreCouponState::Disabled,
            $coupon->getExpiresAt() !== null && $coupon->getExpiresAt() < $now => StoreCouponState::Expired,
            $coupon->getMaxUses() !== null && $uses >= $coupon->getMaxUses() => StoreCouponState::Exhausted,
            $coupon->getStartsAt() !== null && $coupon->getStartsAt() > $now => StoreCouponState::Scheduled,
            default => StoreCouponState::Active,
        };
    }

    private function integer(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : max(1, (int) $value);
    }
}
