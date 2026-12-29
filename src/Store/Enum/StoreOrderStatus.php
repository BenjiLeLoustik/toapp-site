<?php

declare(strict_types=1);

namespace App\Store\Enum;

use App\Icon\Enum\Icon;
use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum StoreOrderStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Pending = 'pending';
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function tone(): string
    {
        return match ($this) {
            self::Pending, self::Preparing => 'pending',
            self::Shipped, self::Delivered => 'confirmed',
            self::Cancelled => 'cancelled',
        };
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Pending => Icon::Receipt,
            self::Preparing => Icon::Package,
            self::Shipped => Icon::Truck,
            self::Delivered => Icon::CircleCheck,
            self::Cancelled => Icon::CircleX,
        };
    }
}
