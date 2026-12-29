<?php

declare(strict_types=1);

namespace App\Statistics;

use App\Statistics\Enum\StatisticsPeriod;
use App\Store\Enum\StoreOrderStatus;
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
        private SiteStatistics $statistics,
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
            'trend' => $this->statistics->trend($period, $this->receivedByDay($period->previous($start), $live)),
            'received' => $this->received($live),
            'earned' => ['period' => $this->earned($live, $start), 'total' => $this->earned($live)],
            'paid' => ['period' => $this->withdrawn('`tikos` - `fee`', $live, $start), 'total' => $this->withdrawn('`tikos` - `fee`', $live)],
            'circulating' => $this->sum('SELECT SUM(`balance`) FROM `wallet` WHERE `balance` > 0'),
        ];
    }

    private function receivedByDay(DateTimeImmutable $since, bool $live): array
    {
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT DATE(COALESCE(`paid_at`, `created_at`)) AS day, SUM(' . self::RECEIVED . ') AS total FROM `tiko_purchase`'
            . ' WHERE `status` = :status AND `live` = :live AND `currency` = :currency AND COALESCE(`paid_at`, `created_at`) >= :since GROUP BY day',
            [...$this->purchase($live), 'since' => $since->format(self::DATE_FORMAT)],
        );

        return array_map('intval', array_column($rows, 'total', 'day'));
    }

    private function received(bool $live): int
    {
        return $this->sum(
            'SELECT SUM(' . self::RECEIVED . ') FROM `tiko_purchase` WHERE `status` = :status AND `live` = :live AND `currency` = :currency',
            $this->purchase($live),
        );
    }

    private function purchase(bool $live): array
    {
        return ['status' => PurchaseStatus::Paid->value, 'live' => (int) $live, 'currency' => TikoFormatter::VALUE_CURRENCY];
    }

    private function earned(bool $live, ?DateTimeImmutable $since = null): int
    {
        return $this->sum(
            'SELECT SUM(`items_total` + `shipping_price`) FROM `store_order` WHERE `status` != :cancelled',
            ['cancelled' => StoreOrderStatus::Cancelled->value],
            '`created_at`',
            $since,
        )
            + $this->sum('SELECT SUM(`amount` - `refunded_amount`) FROM `event_boost` WHERE 1 = 1', [], '`created_at`', $since)
            + $this->withdrawn('`fee`', $live, $since);
    }

    private function withdrawn(string $amount, bool $live, ?DateTimeImmutable $since = null): int
    {
        return $this->sum(
            'SELECT SUM(' . $amount . ') FROM `tiko_withdrawal` WHERE `status` = :status AND `live` = :live',
            ['status' => WithdrawalStatus::Sent->value, 'live' => (int) $live],
            '`decided_at`',
            $since,
        );
    }

    private function sum(string $sql, array $parameters = [], string $date = '', ?DateTimeImmutable $since = null): int
    {
        if ($since !== null) {
            $sql .= ' AND ' . $date . ' >= :since';
            $parameters['since'] = $since->format(self::DATE_FORMAT);
        }

        return (int) $this->entityManager->getConnection()->fetchOne($sql, $parameters);
    }
}
