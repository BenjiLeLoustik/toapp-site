<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Membership;
use App\Entity\User;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class MembershipRepository extends AbstractRepository
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    protected string $entityClass = Membership::class;

    public function findOneByUser(User $user): ?Membership
    {
        return $this->findOneBy(['user' => $user]);
    }

    public function findDue(DateTimeImmutable $now, int $limit): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.endsAt <= :now')
            ->setParameter('now', $now)
            ->orderBy('m.endsAt')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findToRemind(DateTimeImmutable $until, int $limit): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.endsAt <= :until')
            ->andWhere('m.renewing = :renewing')
            ->andWhere('m.remindedAt IS NULL')
            ->setParameter('until', $until)
            ->setParameter('renewing', true)
            ->orderBy('m.endsAt')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function createSearchQuery(string $query, ?int $plan, string $state): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.user', 'u')
            ->addSelect('u')
            ->leftJoin('m.plan', 'p')
            ->addSelect('p')
            ->orderBy('m.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($plan !== null) {
            $queryBuilder->andWhere('m.plan = :plan')->setParameter('plan', $plan);
        }

        if ($state === 'offered') {
            $queryBuilder->andWhere('m.reference IS NULL');
        } elseif ($state !== '') {
            $queryBuilder
                ->andWhere('m.reference IS NOT NULL')
                ->andWhere('m.renewing = :renewing')
                ->setParameter('renewing', $state === 'renewing');
        }

        return $queryBuilder;
    }

    public function countByPlan(): array
    {
        $rows = $this->createQueryBuilder('m')
            ->select('m.plan AS plan', 'COUNT(m.id) AS total')
            ->groupBy('m.plan')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'plan'));
    }

    public function monthlyIncome(): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('SUM(m.price) AS total')
            ->where('m.renewing = :renewing')
            ->setParameter('renewing', true)
            ->getSingleScalarResult();
    }

    public function syncEventFormats(?User $user = null): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'UPDATE `user` u'
            . ' LEFT JOIN `membership` m ON m.`user_id` = u.`id` AND (m.`ends_at` IS NULL OR m.`ends_at` > :now)'
            . ' LEFT JOIN `membership_plan` p ON p.`id` = COALESCE(m.`plan_id`, (SELECT s.`id` FROM `membership_plan` s WHERE s.`standard` = 1 LIMIT 1))'
            . ' SET u.`event_format` = p.`event_format`'
            . ' WHERE NOT (u.`event_format` <=> p.`event_format`)' . ($user === null ? '' : ' AND u.`id` = :user'),
            ['now' => (new DateTimeImmutable())->format(self::DATE_FORMAT)] + ($user === null ? [] : ['user' => $user->getId()]),
        );
    }
}
