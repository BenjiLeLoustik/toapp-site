<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserReport;
use App\Entity\UserVote;
use App\Helper\StringHelper;
use App\Profile\Report\Enum\UserReportStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class UserReportRepository extends AbstractRepository
{
    protected string $entityClass = UserReport::class;

    public function createSearchQuery(string $query, ?UserReportStatus $status): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.target', 'target')
            ->addSelect('target')
            ->leftJoin('r.reporter', 'reporter')
            ->addSelect('reporter')
            ->orderBy('r.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('r.targetName LIKE :query OR CONCAT(target.firstName, \' \', target.lastName) LIKE :query OR CONCAT(reporter.firstName, \' \', reporter.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('r.status = :status')
                ->setParameter('status', $status->value);
        }

        return $queryBuilder;
    }

    public function hasOpen(User $reporter, User $target, ?UserVote $review): bool
    {
        return $this->count([
            'reporter' => $reporter,
            'target' => $target,
            'review' => $review,
            'status' => UserReportStatus::Pending,
        ]) > 0;
    }

    public function countSince(User $reporter, DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id) AS total')
            ->where('r.reporter = :reporter')
            ->andWhere('r.createdAt >= :since')
            ->setParameter('reporter', $reporter)
            ->setParameter('since', $since)
            ->getSingleScalarResult();
    }

    public function countPending(): int
    {
        return $this->count(['status' => UserReportStatus::Pending]);
    }
}
