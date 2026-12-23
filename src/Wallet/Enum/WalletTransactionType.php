<?php

declare(strict_types=1);

namespace App\Wallet\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum WalletTransactionType: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Credit = 'credit';
    case Debit = 'debit';
    case Topup = 'topup';
    case Purchase = 'purchase';
    case Refund = 'refund';
    case Sale = 'sale';
    case Withdrawal = 'withdrawal';
    case WithdrawalReturn = 'withdrawal_return';
    case Closure = 'closure';

    public static function manual(): array
    {
        return [self::Credit, self::Debit];
    }

    public function icon(): string
    {
        return match ($this) {
            self::Credit => 'plus',
            self::Debit => 'minus',
            self::Topup => 'credit-card',
            self::Purchase => 'ticket',
            self::Refund => 'undo-2',
            self::Sale => 'hand-coins',
            self::Withdrawal => 'landmark',
            self::WithdrawalReturn => 'undo-2',
            self::Closure => 'lock',
        };
    }

    public function isEarning(): bool
    {
        return in_array($this, [self::Sale, self::Withdrawal, self::WithdrawalReturn], true);
    }
}
