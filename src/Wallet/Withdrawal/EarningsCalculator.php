<?php

declare(strict_types=1);

namespace App\Wallet\Withdrawal;

use App\Entity\User;
use App\Repository\WalletTransactionRepository;
use App\Wallet\Enum\WalletTransactionType;

class EarningsCalculator
{
    public function __construct(
        private WalletTransactionRepository $transactions,
    ) {
    }

    public function withdrawable(User $user): int
    {
        return $this->calculate($this->transactions->movements($user));
    }

    public function calculate(iterable $movements): int
    {
        $earned = 0;

        foreach ($movements as $movement) {
            if (WalletTransactionType::from($movement['type'])->isEarning()) {
                $earned += (int) $movement['amount'];
            }

            $earned = max(0, min($earned, (int) $movement['balance']));
        }

        return $earned;
    }
}
