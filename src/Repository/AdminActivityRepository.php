<?php

declare(strict_types=1);

namespace App\Repository;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityFilter;
use App\Activity\Enum\ActivityType;
use App\Entity\AdminActivity;
use App\Entity\User;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class AdminActivityRepository extends AbstractRepository
{
    protected string $entityClass = AdminActivity::class;

    public function add(
        User $user,
        ActivityType $type,
        ?AdminPermission $section = null,
        ?int $subjectId = null,
        ?string $subjectName = null,
        ?string $locale = null,
        array $changes = [],
    ): void {
        $this->orm->getConnection()->executeStatement(
            'INSERT INTO `admin_activity` (`user_id`, `role_id`, `user_name`, `type`, `section`, `subject_id`, `subject_name`, `locale`, `changes`, `created_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $user->getId(),
                $user->getAdminRole()?->getId(),
                mb_substr($user->getFullName() ?: (string) $user->getEmail(), 0, 200),
                $type->value,
                $section?->value,
                $subjectId,
                $subjectName === null ? null : mb_substr($subjectName, 0, 200),
                $locale,
                json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            ],
        );
    }

    public function createSearchQuery(ActivityFilter $filter): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'user')
            ->addSelect('user')
            ->leftJoin('a.role', 'role')
            ->addSelect('role')
            ->orderBy('a.id', 'DESC');

        foreach (preg_split('/\s+/', $filter->getQuery(), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $index => $word) {
            $queryBuilder
                ->andWhere(sprintf('a.userName LIKE :word%1$d OR a.subjectName LIKE :word%1$d OR user.email LIKE :word%1$d', $index))
                ->setParameter('word' . $index, '%' . StringHelper::escapeLike($word) . '%');
        }

        if ($filter->getType() !== null) {
            $queryBuilder->andWhere('a.type = :type')->setParameter('type', $filter->getType()->value);
        }

        if ($filter->getSection() !== null) {
            $queryBuilder->andWhere('a.section = :section')->setParameter('section', $filter->getSection()->value);
        }

        if ($filter->getRole() !== null) {
            $queryBuilder->andWhere('a.role = :role')->setParameter('role', $filter->getRole()->getId());
        }

        if ($filter->getPeriod() !== null) {
            $queryBuilder->andWhere('a.createdAt >= :since')->setParameter('since', $filter->getPeriod()->since()->format('Y-m-d H:i:s'));
        }

        return $queryBuilder;
    }
}
