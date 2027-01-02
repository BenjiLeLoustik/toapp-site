<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HelpCategory;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class HelpCategoryRepository extends AbstractRepository
{
    protected string $entityClass = HelpCategory::class;

    public function findAllForAdmin(): array
    {
        return $this->createListQuery()->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createListQuery()
            ->where('c.enabled = :enabled')
            ->setParameter('enabled', true)
            ->getResult();
    }

    private function createListQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.translations', 't')
            ->addSelect('t')
            ->orderBy('c.position')
            ->addOrderBy('c.id');
    }
}
