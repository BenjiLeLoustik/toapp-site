<?php

declare(strict_types=1);

namespace App\Wallet\Withdrawal\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum WithdrawalStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Pending = 'pending';
    case Sent = 'sent';
    case Refused = 'refused';

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Sent => 'confirmed',
            self::Refused => 'refused',
        };
    }
}
