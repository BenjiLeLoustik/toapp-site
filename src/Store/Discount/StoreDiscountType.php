<?php

declare(strict_types=1);

namespace App\Store\Discount;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum StoreDiscountType: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    public const RATE_MAX = 100;

    case Percent = 'percent';
    case Amount = 'amount';

    public function reduction(int $price, int $value): int
    {
        return max(0, min($price, $this === self::Percent ? (int) round($price * $value / self::RATE_MAX) : $value));
    }
}
