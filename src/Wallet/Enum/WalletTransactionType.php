<?php

declare(strict_types=1);

namespace App\Wallet\Enum;

use App\Icon\Enum\Icon;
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
    case Membership = 'membership';
    case MembershipRefund = 'membership_refund';
    case Order = 'order';
    case OrderRefund = 'order_refund';
    case Closure = 'closure';

    public static function manual(): array
    {
        return [self::Credit, self::Debit];
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Credit => Icon::Plus,
            self::Debit => Icon::Minus,
            self::Topup => Icon::CreditCard,
            self::TopupReversal => Icon::RotateCcw,
            self::TopupReturn => Icon::Undo2,
            self::Purchase => Icon::Ticket,
            self::Refund => Icon::Undo2,
            self::Sale => Icon::HandCoins,
            self::Withdrawal => Icon::Landmark,
            self::WithdrawalReturn => Icon::Undo2,
            self::Boost => Icon::Rocket,
            self::BoostRefund => Icon::Undo2,
            self::Membership => Icon::Crown,
            self::MembershipRefund => Icon::Undo2,
            self::Order => Icon::ShoppingCart,
            self::OrderRefund => Icon::Undo2,
            self::Closure => Icon::Lock,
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
