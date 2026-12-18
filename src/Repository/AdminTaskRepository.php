<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dashboard\Task\TaskFilter;
use App\Entity\AdminTask;
use App\Entity\AdminTaskStatus;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class AdminTaskRepository extends AbstractRepository
{
    protected string $entityClass = AdminTask::class;

    public function findOpen(): array
    {
        return $this->createOpenQueryBuilder()
            ->leftJoin('t.assignees', 'a')
            ->addSelect('a')
            ->orderBy('t.id', 'DESC')
            ->getResult();
    }

    public function findOpenAutomatic(): array
    {
        return $this->createOpenQueryBuilder()
            ->andWhere('t.source IS NOT NULL')
            ->getResult();
    }

    public function findOneBySource(string $source, int $sourceId): ?AdminTask
    {
        return $this->findOneBy(['source' => $source, 'sourceId' => $sourceId]);
    }

    public function findDone(int $limit): array
    {
        return $this->createQueryBuilder('t')
            ->join('t.status', 's')
            ->where('s.closed = :closed')
            ->setParameter('closed', true)
            ->orderBy('t.completedAt', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findByStatus(AdminTaskStatus $status): array
    {
        return $this->findBy(['status' => $status]);
    }

    public function createFilterQuery(TaskFilter $filter, ?User $viewer): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->leftJoin('t.status', 's')
            ->addSelect('s')
            ->leftJoin('t.space', 'sp')
            ->addSelect('sp');

        if ($filter->query !== '') {
            $queryBuilder
                ->andWhere('(t.title LIKE :query OR t.description LIKE :query)')
                ->setParameter('query', '%' . addcslashes($filter->query, '%_\\') . '%');
        }

        if ($filter->space === TaskFilter::NONE) {
            $queryBuilder->andWhere('t.space IS NULL');
        } elseif ($filter->space !== null) {
            $queryBuilder->andWhere('t.space = :space')->setParameter('space', (int) $filter->space);
        }

        if ($filter->status === TaskFilter::OPEN) {
            $queryBuilder->andWhere('(s.id IS NULL OR s.closed = :closed)')->setParameter('closed', false);
        } elseif ($filter->status === TaskFilter::CLOSED) {
            $queryBuilder->andWhere('s.closed = :closed')->setParameter('closed', true);
        } elseif ($filter->status !== null && $filter->status !== TaskFilter::ALL) {
            $queryBuilder->andWhere('t.status = :status')->setParameter('status', (int) $filter->status);
        }

        if ($filter->priority !== null) {
            $queryBuilder->andWhere('t.priority = :priority')->setParameter('priority', $filter->priority);
        }

        if ($filter->assignee === TaskFilter::NONE) {
            $queryBuilder->leftJoin('t.assignees', 'a')->andWhere('a.id IS NULL');
        } elseif ($filter->assignee !== null) {
            $id = $filter->assignee === TaskFilter::MINE ? (int) $viewer?->getId() : (int) $filter->assignee;
            $queryBuilder->join('t.assignees', 'a')->andWhere('a.id = :assignee')->setParameter('assignee', $id);
        }

        return match ($filter->sort) {
            TaskFilter::SORT_DUE => $queryBuilder->orderBy('t.dueAt IS NULL')->addOrderBy('t.dueAt')->addOrderBy('t.id', 'DESC'),
            TaskFilter::SORT_TITLE => $queryBuilder->orderBy('t.title')->addOrderBy('t.id', 'DESC'),
            TaskFilter::SORT_UPDATED => $queryBuilder->orderBy('t.updatedAt', 'DESC')->addOrderBy('t.id', 'DESC'),
            default => $queryBuilder->orderBy('t.id', 'DESC'),
        };
    }

    public function countOpenBySpace(): array
    {
        $rows = $this->createOpenQueryBuilder()
            ->select('t.space AS space', 'COUNT(t.id) AS total')
            ->groupBy('t.space')
            ->getScalarResult();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['space']] = (int) $row['total'];
        }

        return $counts;
    }

    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t.status AS status', 'COUNT(t.id) AS total')
            ->groupBy('t.status')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'status'));
    }

    public function countBySpace(): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t.space AS space', 'COUNT(t.id) AS total')
            ->groupBy('t.space')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'space'));
    }

    public function countOpenAssignedTo(User $user): int
    {
        return (int) $this->createOpenQueryBuilder()
            ->select('COUNT(t.id)')
            ->join('t.assignees', 'a')
            ->andWhere('a.id = :user')
            ->setParameter('user', $user->getId())
            ->getSingleScalarResult();
    }

    private function createOpenQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.status', 's')
            ->where('(s.id IS NULL OR s.closed = :closed)')
            ->setParameter('closed', false);
    }
}
