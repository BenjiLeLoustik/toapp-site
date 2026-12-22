<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminRole;
use App\Entity\User;
use App\Entity\Wallet;
use App\Helper\StringHelper;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class UserRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = User::class;

    public const FILTER_ADMIN = 'admin';

    public const FILTER_BLOCKED = 'blocked';

    public const FILTER_ROLE = 'role-';

    public function createSearchQuery(string $query, string $filter): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('u')->where('u.deletedAt IS NULL')->orderBy('u.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($filter === self::FILTER_ADMIN) {
            $queryBuilder->andWhere('u.adminRole IS NOT NULL');
        } elseif (str_starts_with($filter, self::FILTER_ROLE)) {
            $queryBuilder
                ->andWhere('u.adminRole = :role')
                ->setParameter('role', (int) substr($filter, strlen(self::FILTER_ROLE)));
        } elseif ($filter === self::FILTER_BLOCKED) {
            $queryBuilder->andWhere('u.blockedAt IS NOT NULL');
        }

        return $queryBuilder;
    }

    public function createWalletQuery(string $query, bool $funded): QueryBuilder
    {
        $queryBuilder = $this->createSearchQuery($query, '')
            ->leftJoin(Wallet::class, 'w', 'w.user = u.id')
            ->orderBy('w.balance', 'DESC')
            ->addOrderBy('u.id', 'DESC');

        if ($funded) {
            $queryBuilder->andWhere('w.balance > 0');
        }

        return $queryBuilder;
    }

    public function findAdmins(): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.adminRole IS NOT NULL')
            ->orderBy('u.firstName')
            ->addOrderBy('u.lastName')
            ->getResult();
    }

    public function findByAdminRole(AdminRole $role): array
    {
        return $this->findBy(['adminRole' => $role], ['firstName' => 'ASC', 'lastName' => 'ASC']);
    }

    public function countByAdminRole(): array
    {
        $rows = $this->createQueryBuilder('u')
            ->select('u.adminRole AS role', 'COUNT(u.id) AS total')
            ->where('u.adminRole IS NOT NULL')
            ->groupBy('u.adminRole')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'role'));
    }

    public function countCreatedByDay(DateTimeImmutable $since): array
    {
        return $this->countByDay($this->createQueryBuilder('u'), 'u.createdAt', 'u.id', $since);
    }
}
