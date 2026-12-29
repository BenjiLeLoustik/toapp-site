<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\WalletTransaction;
use App\Helper\StringHelper;
use App\Wallet\Enum\WalletTransactionType;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class WalletTransactionRepository extends AbstractRepository
{
    protected string $entityClass = WalletTransaction::class;

    public function findOneByReference(string $reference): ?WalletTransaction
    {
        return $this->findOneBy(['reference' => $reference]);
    }

    public function createHistoryQuery(User $user): QueryBuilder
    {
        return $this->createQueryBuilder('t')
            ->innerJoin('t.wallet', 'w')
            ->where('w.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.id', 'DESC');
    }

    public function createFilteredQuery(User $user, string $query, array $matches, ?WalletTransactionType $type, ?DateTimeImmutable $since): QueryBuilder
    {
        $queryBuilder = $this->createHistoryQuery($user);

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(t.reference LIKE :query OR t.reason LIKE :query' . ($matches === [] ? '' : ' OR t.type IN (:matches)') . ')')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');

            if ($matches !== []) {
                $queryBuilder->setParameter('matches', array_column($matches, 'value'));
            }
        }

        if ($type !== null) {
            $queryBuilder->andWhere('t.type = :type')->setParameter('type', $type->value);
        }

        if ($since !== null) {
            $queryBuilder->andWhere('t.createdAt >= :since')->setParameter('since', $since);
        }

        return $queryBuilder;
    }

    public function types(User $user): array
    {
        $values = $this->orm->getConnection()->fetchAllAssociative(
            'SELECT DISTINCT t.`type` AS `type` FROM `wallet_transaction` t INNER JOIN `wallet` w ON w.`id` = t.`wallet_id` WHERE w.`user_id` = :user',
            ['user' => $user->getId()],
        );
        $values = array_column($values, 'type');

        return array_values(array_filter(
            WalletTransactionType::cases(),
            static fn (WalletTransactionType $type): bool => in_array($type->value, $values, true),
        ));
    }

    public function movements(User $user): array
    {
        return $this->orm->getConnection()->fetchAllAssociative(
            'SELECT t.`type` AS `type`, t.`amount` AS `amount`, t.`balance_after` AS `balance`, t.`created_at` AS `date` FROM `wallet_transaction` t INNER JOIN `wallet` w ON w.`id` = t.`wallet_id` WHERE w.`user_id` = :user ORDER BY t.`id`',
            ['user' => $user->getId()],
        );
    }

    public function countForUser(User $user): int
    {
        return (int) $this->createHistoryQuery($user)
            ->select('COUNT(t.id)')
            ->getSingleScalarResult();
    }

    public function totalSales(User $user): int
    {
        return (int) $this->createHistoryQuery($user)
            ->select('SUM(t.amount)')
            ->andWhere('t.type = :sale')
            ->setParameter('sale', WalletTransactionType::Sale->value)
            ->getSingleScalarResult();
    }

    public function totals(User $user): array
    {
        $row = $this->createHistoryQuery($user)
            ->select(
                'SUM(CASE WHEN t.amount > 0 THEN t.amount ELSE 0 END) AS received',
                'SUM(CASE WHEN t.amount < 0 THEN t.amount ELSE 0 END) AS spent',
            )
            ->getScalarResult()[0] ?? [];

        return ['received' => (int) ($row['received'] ?? 0), 'spent' => abs((int) ($row['spent'] ?? 0))];
    }
}
