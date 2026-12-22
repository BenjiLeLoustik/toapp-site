<?php

declare(strict_types=1);

namespace App\Wallet\Shop\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum PackDiscount: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    private const PERCENT_BASE = 10000;

    case Percent = 'percent';
    case Amount = 'amount';

    public function apply(int $price, int $discount): int
    {
        return max(0, $price - match ($this) {
            self::Percent => (int) round($price * $discount / self::PERCENT_BASE),
            self::Amount => $discount,
        });
    }
}
