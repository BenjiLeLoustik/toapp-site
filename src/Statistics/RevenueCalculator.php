<?php

declare(strict_types=1);

namespace App\Statistics;

use App\Expense\ExpenseManager;
use App\Statistics\Enum\StatisticsPeriod;
use App\Wallet\Enum\WalletTransactionType as Type;
use App\Wallet\Purchase\Enum\PurchaseStatus;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoFormatter;
use App\Wallet\Withdrawal\Enum\WithdrawalStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class RevenueCalculator
{
    private const DAY_FORMAT = 'Y-m-d';

    private const GAINS = [Type::Order, Type::OrderRefund, Type::Boost, Type::BoostRefund, Type::Membership, Type::MembershipRefund, Type::Closure];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TikoOrigins $origins,
        private ExpenseManager $expenses,
        private ShopSettingsManager $settings,
    ) {
    }

    public function overview(StatisticsPeriod $period, bool $live): array
    {
        $today = new DateTimeImmutable('today');
        $start = $period->start($today);
        $days = $this->days($live, $today);
        $points = [];

        for ($date = $start; $date <= $today; $date = $next) {
            $next = $date->modify($period->step());
            $statement = $this->statement($days, $start, $next->modify('-1 day'));
            $points[] = ['date' => $date, 'total' => $statement->getTotal(), 'real' => $statement->real];
        }

        return [
            'period' => $this->statement($days, $start, $today),
            'all' => $this->statement($days),
            'chart' => new RevenueChart($points),
            'unknownFees' => $this->unknownFees($live),
        ];
    }

    private function statement(array $days, ?DateTimeImmutable $from = null, ?DateTimeImmutable $to = null): RevenueStatement
    {
        $first = $from?->format(self::DAY_FORMAT) ?? '';
        $last = $to?->format(self::DAY_FORMAT) ?? '9';
        $sums = array_fill_keys(RevenueStatement::DAILY, 0);

        foreach ($days as $day => $values) {
            if ($day >= $first && $day <= $last) {
                foreach ($values as $name => $value) {
                    $sums[$name] += $value;
                }
            }
        }

        $settings = $this->settings->get();

        return new RevenueStatement($sums, $settings->getVatRate(), $settings->getTaxRate());
    }

    private function days(bool $live, DateTimeImmutable $today): array
    {
        $days = [];
        $withdrawals = [];

        foreach ($this->origins->movements($live) as $movement) {
            if ($movement['type'] === Type::Withdrawal) {
                $withdrawals[$movement['reference']] = $movement['offered'] + $movement['test'];
            }

            if (!in_array($movement['type'], self::GAINS, true)) {
                continue;
            }

            $sign = $movement['amount'] < 0 ? 1 : -1;
            $this->add($days, $movement['day'], 'total', -$movement['amount']);
            $this->add($days, $movement['day'], 'offered', $sign * $movement['offered']);
            $this->add($days, $movement['day'], 'test', $sign * $movement['test']);
        }

        foreach ($this->withdrawals($live) as $withdrawal) {
            $this->add($days, $withdrawal['day'], 'total', (int) $withdrawal['fee']);
            $this->add($days, $withdrawal['day'], 'converted', $withdrawals[$withdrawal['reference']] ?? 0);
        }

        foreach ($this->fees($live) as $fee) {
            $this->add($days, $fee['day'], 'stripe', (int) $fee['total']);
        }

        foreach ($this->expenses->byDay($today) as $day => $amount) {
            $this->add($days, $day, 'expenses', $amount);
        }

        return $days;
    }

    private function add(array &$days, string $day, string $name, int $amount): void
    {
        $days[$day][$name] = ($days[$day][$name] ?? 0) + $amount;
    }

    private function withdrawals(bool $live): array
    {
        return $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT `reference`, `fee`, SUBSTRING(`decided_at`, 1, 10) AS day FROM `tiko_withdrawal` WHERE `status` = :status AND `live` = :live',
            ['status' => WithdrawalStatus::Sent->value, 'live' => (int) $live],
        );
    }

    private function fees(bool $live): array
    {
        return $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT SUBSTRING(COALESCE(`paid_at`, `created_at`), 1, 10) AS day, SUM(`stripe_fee`) AS total FROM `tiko_purchase`'
            . ' WHERE `status` = :status AND `live` = :live AND `currency` = :currency AND `stripe_fee` IS NOT NULL GROUP BY day',
            $this->purchases($live),
        );
    }

    private function unknownFees(bool $live): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM `tiko_purchase` WHERE `status` = :status AND `live` = :live AND `currency` = :currency AND `stripe_fee` IS NULL',
            $this->purchases($live),
        );
    }

    private function purchases(bool $live): array
    {
        return ['status' => PurchaseStatus::Paid->value, 'live' => (int) $live, 'currency' => TikoFormatter::VALUE_CURRENCY];
    }
}
