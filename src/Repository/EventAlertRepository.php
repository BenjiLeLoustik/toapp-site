<?php

declare(strict_types=1);

namespace App\Repository;

use App\Alert\Enum\AlertFrequency;
use App\Entity\EventAlert;
use App\Entity\User;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventAlertRepository extends AbstractRepository
{
    protected string $entityClass = EventAlert::class;

    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.locality', 'locality')
            ->addSelect('locality')
            ->where('a.user = :user')
            ->setParameter('user', $user)
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->getResult();
    }

    public function findDue(AlertFrequency $frequency, DateTimeImmutable $now, int $afterId, int $limit): array
    {
        return $this->createQueryBuilder('a')
            ->innerJoin('a.user', 'u')
            ->addSelect('u')
            ->leftJoin('a.locality', 'locality')
            ->addSelect('locality')
            ->where('a.enabled = :enabled')
            ->andWhere('a.frequency = :frequency')
            ->andWhere('a.checkedAt <= :checkedAt')
            ->andWhere('a.id > :afterId')
            ->andWhere('u.deletedAt IS NULL')
            ->setParameter('enabled', true)
            ->setParameter('frequency', $frequency->value)
            ->setParameter('checkedAt', $now->modify($frequency->delay()))
            ->setParameter('afterId', $afterId)
            ->orderBy('a.id')
            ->setMaxResults($limit)
            ->getResult();
    }
}
