<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TikoWithdrawal;
use App\Entity\User;
use App\Helper\StringHelper;
use App\Wallet\Withdrawal\Enum\WithdrawalStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class TikoWithdrawalRepository extends AbstractRepository
{
    protected string $entityClass = TikoWithdrawal::class;

    public function hasPending(User $user): bool
    {
        return $this->count(['user' => $user, 'status' => WithdrawalStatus::Pending]) > 0;
    }

    public function countPending(): int
    {
        return $this->count(['status' => WithdrawalStatus::Pending]);
    }

    public function lock(TikoWithdrawal $withdrawal): void
    {
        $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `tiko_withdrawal` WHERE `id` = :id FOR UPDATE',
            ['id' => $withdrawal->getId()],
        );
        $this->orm->refresh($withdrawal);
    }

    public function createHistoryQuery(User $user, string $query, ?WithdrawalStatus $status, ?DateTimeImmutable $since): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('w')
            ->where('w.user = :user')
            ->setParameter('user', $user)
            ->orderBy('w.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(w.reference LIKE :query OR w.note LIKE :query)')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        return $this->filter($queryBuilder, $status, $since);
    }

    public function createSearchQuery(string $query, ?WithdrawalStatus $status, ?DateTimeImmutable $since = null): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('w')
            ->leftJoin('w.user', 'u')
            ->addSelect('u')
            ->orderBy('w.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(w.reference LIKE :query OR w.transferId LIKE :query OR u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query)')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        return $this->filter($queryBuilder, $status, $since);
    }

    private function filter(QueryBuilder $queryBuilder, ?WithdrawalStatus $status, ?DateTimeImmutable $since): QueryBuilder
    {
        if ($status !== null) {
            $queryBuilder->andWhere('w.status = :status')->setParameter('status', $status->value);
        }

        if ($since !== null) {
            $queryBuilder->andWhere('w.createdAt >= :since')->setParameter('since', $since);
        }

        return $queryBuilder;
    }

    public function summary(bool $live): array
    {
        $summary = ['pending' => 0, 'sent' => 0, 'fees' => 0];
        $rows = $this->createQueryBuilder('w')
            ->select('w.status AS status', 'SUM(w.tikos) AS tikos', 'SUM(w.fee) AS fees')
            ->where('w.live = :live')
            ->andWhere('w.status != :refused')
            ->setParameter('live', $live)
            ->setParameter('refused', WithdrawalStatus::Refused->value)
            ->groupBy('w.status')
            ->getScalarResult();

        foreach ($rows as $row) {
            $status = $row['status'] instanceof WithdrawalStatus ? $row['status']->value : (string) $row['status'];
            $summary[$status] = (int) $row['tikos'] - (int) $row['fees'];

            if ($status === WithdrawalStatus::Sent->value) {
                $summary['fees'] = (int) $row['fees'];
            }
        }

        return $summary;
    }
}
