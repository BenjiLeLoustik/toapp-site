<?php

declare(strict_types=1);

namespace App\Statistics;

use App\Wallet\Enum\WalletTransactionType as Type;
use App\Wallet\Purchase\Enum\PurchaseStatus;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class TikoOrigins
{
    private const NOTHING = ['offered' => 0, 'test' => 0];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function movements(bool $live): array
    {
        $connection = $this->entityManager->getConnection();
        $purchases = $connection->fetchAllAssociative(
            'SELECT `reference`, `tikos`, `price`, `live` FROM `tiko_purchase` WHERE `status` = :status',
            ['status' => PurchaseStatus::Paid->value],
        );
        $reservations = $connection->fetchAllAssociative(
            'SELECT `reference`, `event_id`, `paid_out_at` FROM `event_reservation` WHERE `paid_out_at` IS NOT NULL ORDER BY `id`',
        );
        $transactions = $connection->fetchAllAssociative(
            'SELECT `wallet_id`, `type`, `reference`, `amount`, `created_at` FROM `wallet_transaction` ORDER BY `id`',
        );

        return $this->resolve($transactions, $purchases, $reservations, $live);
    }

    public function resolve(array $transactions, array $purchases, array $reservations, bool $live): array
    {
        $purchases = array_column($purchases, null, 'reference');
        $sales = [];
        $pools = [];
        $sources = [];
        $movements = [];

        foreach ($reservations as $reservation) {
            $sales[(int) $reservation['event_id']][] = $reservation;
        }

        foreach ($transactions as $transaction) {
            $type = Type::from($transaction['type']);
            $reference = $transaction['reference'];
            $amount = abs((int) $transaction['amount']);
            $pool = $pools[$transaction['wallet_id']] ?? self::NOTHING;
            $key = $this->source($type, $reference);
            $spent = (int) $transaction['amount'] < 0;
            $origin = match ($type) {
                Type::Credit => ['offered' => $amount, 'test' => 0],
                Type::Topup => $this->bought($purchases[$reference] ?? null, $amount, $live),
                Type::TopupReturn, Type::Refund, Type::WithdrawalReturn, Type::BoostRefund, Type::MembershipRefund, Type::OrderRefund => $this->share($sources[$key] ?? null, $amount),
                Type::TopupReversal => $this->limit($this->share($sources[$key] ?? null, $amount), $pool),
                Type::Sale => $this->sold($sources, $sales, $reference, $transaction['created_at'], $amount),
                Type::Debit => $this->take($pool, $amount, ['offered', 'test']),
                default => $this->take($pool, $amount, ['test', 'offered']),
            };

            if (in_array($type, [Type::Topup, Type::Purchase, Type::Withdrawal, Type::Boost, Type::Membership, Type::Order], true)) {
                $sources[$key] = ['amount' => $amount, ...$origin];
            }

            foreach ($origin as $name => $value) {
                $pool[$name] += $spent ? -$value : $value;
            }

            $pools[$transaction['wallet_id']] = $pool;
            $movements[] = [
                'type' => $type,
                'reference' => $reference,
                'day' => substr($transaction['created_at'], 0, 10),
                'amount' => (int) $transaction['amount'],
                ...$origin,
            ];
        }

        return $movements;
    }

    private function source(Type $type, string $reference): string
    {
        return match ($type) {
            Type::TopupReversal, Type::TopupReturn => (string) preg_replace('/-A\d+$/D', '', $reference),
            Type::Purchase => (string) preg_replace('/-P$/D', '', $reference),
            Type::Refund => (string) preg_replace('/-(?:C|R\d+)$/D', '', $reference),
            Type::WithdrawalReturn => (string) preg_replace('/-R$/D', '', $reference),
            Type::BoostRefund => 'BO-' . substr($reference, 3),
            Type::MembershipRefund => 'MB-' . substr($reference, 3),
            Type::OrderRefund => 'SO-' . substr($reference, 3),
            default => $reference,
        };
    }

    private function bought(?array $purchase, int $amount, bool $live): array
    {
        if ($purchase === null) {
            return self::NOTHING;
        }

        if ($live && !(bool) $purchase['live']) {
            return ['offered' => 0, 'test' => $amount];
        }

        return ['offered' => min($amount, max(0, (int) $purchase['tikos'] - (int) $purchase['price'])), 'test' => 0];
    }

    private function sold(array &$sources, array $sales, string $reference, string $date, int $amount): array
    {
        $event = preg_match('/^E(\d+)-/', $reference, $matches) === 1 ? (int) $matches[1] : 0;
        $limit = date('Y-m-d H:i:s', strtotime($date) + 60);
        $total = ['amount' => 0, ...self::NOTHING];

        foreach ($sales[$event] ?? [] as $reservation) {
            $source = $sources[$reservation['reference']] ?? null;

            if ($source === null || $reservation['paid_out_at'] > $limit) {
                continue;
            }

            foreach ($total as $name => $value) {
                $total[$name] = $value + $source[$name];
            }

            unset($sources[$reservation['reference']]);
        }

        return $this->share($total, $amount);
    }

    private function share(?array $source, int $amount): array
    {
        if ($source === null || $source['amount'] <= 0) {
            return self::NOTHING;
        }

        $ratio = min(1, $amount / $source['amount']);
        $offered = (int) round($source['offered'] * $ratio);

        return ['offered' => $offered, 'test' => min($amount - $offered, (int) round($source['test'] * $ratio))];
    }

    private function take(array $pool, int $amount, array $order): array
    {
        $origin = self::NOTHING;

        foreach ($order as $name) {
            $origin[$name] = max(0, min($pool[$name], $amount));
            $amount -= $origin[$name];
        }

        return $origin;
    }

    private function limit(array $origin, array $pool): array
    {
        return ['offered' => min($origin['offered'], $pool['offered']), 'test' => min($origin['test'], $pool['test'])];
    }
}
