<?php

declare(strict_types=1);

namespace App\Store\Discount;

use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Helper\MoneyHelper;
use App\Wallet\TikoFormatter;

class DiscountEditor
{
    public const INHERITED = 'product';

    public const NONE = 'none';

    public function __construct(
        private DiscountPeriod $period,
    ) {
    }

    public function data(Product|ProductVariant $item): array
    {
        $type = $item->getDiscountType();

        return [
            'discountType' => match (true) {
                $item instanceof ProductVariant && !$item->hasOwnDiscount() => self::INHERITED,
                default => $type?->value ?? self::NONE,
            },
            'discountValue' => $type === null ? null : $this->value($type, (int) $item->getDiscountValue()),
            'discountStartsAt' => $this->period->display($item->getDiscountStartsAt()),
            'discountEndsAt' => $this->period->display($item->getDiscountEndsAt()),
        ];
    }

    public function errors(array $data): array
    {
        $type = StoreDiscountType::tryFrom((string) ($data['discountType'] ?? ''));

        if ($type === null) {
            return [];
        }

        $error = $this->valueError($type, $data['discountValue'] ?? null);

        return array_filter([
            'discountValue' => $error,
            'discountEndsAt' => $this->period->isReversed($data['discountStartsAt'] ?? null, $data['discountEndsAt'] ?? null) ? 'admin.discount_end' : null,
        ]);
    }

    public function apply(Product|ProductVariant $item, array $data): void
    {
        $choice = (string) ($data['discountType'] ?? '');
        $type = StoreDiscountType::tryFrom($choice);

        if ($item instanceof ProductVariant) {
            $item->setOwnDiscount($type !== null || $choice === self::NONE);
        }

        if ($type === null) {
            $item->removeDiscount();

            return;
        }

        $item->setDiscount(
            $type,
            $this->minor($type, $data['discountValue']),
            $this->period->start($data['discountStartsAt'] ?? null),
            $this->period->end($data['discountEndsAt'] ?? null),
        );
    }

    public function value(StoreDiscountType $type, int $value): float|int
    {
        return $type === StoreDiscountType::Percent ? $value : (float) MoneyHelper::fromMinor($value, TikoFormatter::DECIMALS);
    }

    public function minor(StoreDiscountType $type, mixed $value): int
    {
        return $type === StoreDiscountType::Percent ? (int) $value : MoneyHelper::toMinor($value, TikoFormatter::DECIMALS);
    }

    public function valueError(StoreDiscountType $type, mixed $value): ?string
    {
        return match (true) {
            $value === null, $value === '' => 'admin.discount_value',
            $type === StoreDiscountType::Percent && ((float) $value > StoreDiscountType::RATE_MAX || (float) $value < 1 || floor((float) $value) !== (float) $value) => 'admin.discount_rate',
            default => null,
        };
    }
}
