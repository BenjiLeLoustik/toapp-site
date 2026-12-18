<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteMaintenance;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteMaintenanceRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteMaintenance::class;

    public function findActive(?DateTimeImmutable $now = null): ?WebsiteMaintenance
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.translations', 't')->addSelect('t')
            ->where('m.enabled = :enabled')
            ->andWhere('(m.startsAt IS NULL OR m.startsAt <= :now)')
            ->andWhere('(m.endsAt IS NULL OR m.endsAt > :now)')
            ->setParameter('enabled', true)
            ->setParameter('now', $now ?? new DateTimeImmutable())
            ->orderBy('m.startsAt')
            ->getResult()[0] ?? null;
    }

    public function findEnabled(): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.translations', 't')->addSelect('t')
            ->where('m.enabled = :enabled')
            ->setParameter('enabled', true)
            ->orderBy('m.startsAt')
            ->getResult();
    }

    public function findUpcoming(?DateTimeImmutable $now = null): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.translations', 't')->addSelect('t')
            ->where('m.enabled = :enabled')
            ->andWhere('m.startsAt > :now')
            ->setParameter('enabled', true)
            ->setParameter('now', $now ?? new DateTimeImmutable())
            ->orderBy('m.startsAt')
            ->getResult();
    }
}
