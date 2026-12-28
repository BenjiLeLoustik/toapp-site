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
    case TopupReversal = 'topup_reversal';
    case TopupReturn = 'topup_return';
    case Purchase = 'purchase';
    case Refund = 'refund';
    case Sale = 'sale';
    case Withdrawal = 'withdrawal';
    case WithdrawalReturn = 'withdrawal_return';
    case Boost = 'boost';
    case BoostRefund = 'boost_refund';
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
            self::TopupReversal => 'rotate-ccw',
            self::TopupReturn => 'undo-2',
            self::Purchase => 'ticket',
            self::Refund => 'undo-2',
            self::Sale => 'hand-coins',
            self::Withdrawal => 'landmark',
            self::WithdrawalReturn => 'undo-2',
            self::Boost => 'rocket',
            self::BoostRefund => 'undo-2',
            self::Closure => 'lock',
        };
    }

    public function allowsDebt(): bool
    {
        return $this === self::TopupReversal;
    }

    public function isEarning(): bool
    {
        return in_array($this, [self::Sale, self::Withdrawal, self::WithdrawalReturn], true);
    }
}
