<?php

declare(strict_types=1);

namespace App\Wallet\Purchase\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum PurchaseStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Pending = 'pending';
    case Paid = 'paid';
    case Expired = 'expired';

    public function tone(): ?string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Paid => 'confirmed',
            self::Expired => null,
        };
    }
}
