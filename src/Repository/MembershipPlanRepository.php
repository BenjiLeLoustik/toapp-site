<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MembershipPlan;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class MembershipPlanRepository extends AbstractRepository
{
    protected string $entityClass = MembershipPlan::class;

    public function findAllForAdmin(): array
    {
        return $this->createListQuery()->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createListQuery()
            ->where('p.enabled = :enabled')
            ->setParameter('enabled', true)
            ->getResult();
    }

    public function findStandard(): ?MembershipPlan
    {
        return $this->findOneBy(['standard' => true]);
    }

    private function createListQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.translations', 't')
            ->addSelect('t')
            ->orderBy('p.position')
            ->addOrderBy('p.id');
    }
}
