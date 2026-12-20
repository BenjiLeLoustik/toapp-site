<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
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

    public function findOpenMemory(Event $event): array
    {
        return $this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT r.id, r.reason, r.created_at, r.memory_content AS content, r.memory_post_id AS post, r.memory_comment_id AS comment, c.post_id AS comment_post FROM user_report r'
            . ' LEFT JOIN memory_post p ON p.id = r.memory_post_id LEFT JOIN memory_comment c ON c.id = r.memory_comment_id LEFT JOIN memory_post cp ON cp.id = c.post_id'
            . ' WHERE r.status = ? AND r.about_memory = 1 AND COALESCE(p.event_id, cp.event_id) = ? ORDER BY r.id DESC',
            [UserReportStatus::Pending->value, $event->getId()],
        );
    }

    public function countPending(): int
    {
        return $this->count(['status' => UserReportStatus::Pending]);
    }
}
