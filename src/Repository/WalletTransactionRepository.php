<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\WalletTransaction;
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

    public function countForUser(User $user): int
    {
        return (int) $this->createHistoryQuery($user)
            ->select('COUNT(t.id)')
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
