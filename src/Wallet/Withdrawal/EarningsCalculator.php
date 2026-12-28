<?php

declare(strict_types=1);

namespace App\Wallet\Withdrawal;

use App\Entity\User;
use App\Repository\WalletTransactionRepository;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\Shop\ShopSettingsManager;
use DateTimeImmutable;

class EarningsCalculator
{
    public function __construct(
        private WalletTransactionRepository $transactions,
        private ShopSettingsManager $settings,
    ) {
    }

    public function withdrawable(User $user): int
    {
        return $this->overview($user)['available'];
    }

    public function overview(User $user): array
    {
        return $this->calculate($this->transactions->movements($user), $this->settings->get()->getWithdrawalDelay(), new DateTimeImmutable());
    }

    public function calculate(iterable $movements, int $delay, DateTimeImmutable $now): array
    {
        $earned = 0;
        $recent = [];

        foreach ($movements as $movement) {
            $type = WalletTransactionType::from($movement['type']);

            if ($type->isEarning()) {
                $earned += (int) $movement['amount'];
            }

            $earned = max(0, min($earned, (int) $movement['balance']));

            if ($type === WalletTransactionType::Sale) {
                $release = (new DateTimeImmutable($movement['date']))->modify(sprintf('+%d days', $delay));

                if ($release > $now) {
                    $recent[] = ['amount' => (int) $movement['amount'], 'release' => $release];
                }
            }
        }

        $waiting = array_sum(array_column($recent, 'amount'));
        $held = min($earned, $waiting);

        return [
            'available' => $earned - $held,
            'held' => $held,
            'releaseAt' => $this->nextRelease($recent, $waiting, $held),
        ];
    }

    private function nextRelease(array $recent, int $waiting, int $held): ?DateTimeImmutable
    {
        foreach ($recent as $sale) {
            $waiting -= $sale['amount'];

            if ($waiting < $held) {
                return $sale['release'];
            }
        }

        return null;
    }
}
