<?php

declare(strict_types=1);

namespace App\Statistics;

use App\Statistics\Enum\StatisticsPeriod;
use App\Wallet\Purchase\Enum\PurchaseStatus;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\TikoFormatter;
use App\Wallet\Withdrawal\Enum\WithdrawalStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class MoneyStatistics
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    private const RECEIVED = '`price` - LEAST(`price`, `refunded` + `disputed`)';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private RevenueCalculator $revenue,
        private ShopPayment $payment,
    ) {
    }

    public function overview(StatisticsPeriod $period): array
    {
        $start = $period->start(new DateTimeImmutable('today'));
        $live = $this->payment->isLive();

        return [
            'live' => $live,
            'currency' => TikoFormatter::VALUE_CURRENCY,
            'revenue' => $this->revenue->overview($period, $live),
            'received' => ['period' => $this->received($live, $start), 'total' => $this->received($live)],
            'paid' => ['period' => $this->paidOut($live, $start), 'total' => $this->paidOut($live)],
            'circulating' => (int) $this->entityManager->getConnection()->fetchOne('SELECT SUM(`balance`) FROM `wallet` WHERE `balance` > 0'),
        ];
    }

    private function received(bool $live, ?DateTimeImmutable $since = null): int
    {
        return $this->sum(
            'SELECT SUM(' . self::RECEIVED . ') FROM `tiko_purchase` WHERE `status` = :status AND `live` = :live AND `currency` = :currency',
            ['status' => PurchaseStatus::Paid->value, 'live' => (int) $live, 'currency' => TikoFormatter::VALUE_CURRENCY],
            'COALESCE(`paid_at`, `created_at`)',
            $since,
        );
    }

    private function paidOut(bool $live, ?DateTimeImmutable $since = null): int
    {
        return $this->sum(
            'SELECT SUM(`tikos` - `fee`) FROM `tiko_withdrawal` WHERE `status` = :status AND `live` = :live',
            ['status' => WithdrawalStatus::Sent->value, 'live' => (int) $live],
            '`decided_at`',
            $since,
        );
    }

    private function sum(string $sql, array $parameters, string $date, ?DateTimeImmutable $since): int
    {
        if ($since !== null) {
            $sql .= ' AND ' . $date . ' >= :since';
            $parameters['since'] = $since->format(self::DATE_FORMAT);
        }

        return (int) $this->entityManager->getConnection()->fetchOne($sql, $parameters);
    }
}
