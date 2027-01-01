<?php

declare(strict_types=1);

namespace App\Store\Coupon\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum StoreCouponState: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Active = 'active';
    case Scheduled = 'scheduled';
    case Expired = 'expired';
    case Exhausted = 'exhausted';
    case Disabled = 'disabled';

    public function tone(): ?string
    {
        return match ($this) {
            self::Active => 'confirmed',
            self::Scheduled => 'pending',
            self::Expired, self::Exhausted => 'cancelled',
            self::Disabled => null,
        };
    }
}
