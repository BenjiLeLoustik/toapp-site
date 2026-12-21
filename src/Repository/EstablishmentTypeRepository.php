<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EstablishmentType;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentTypeRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentType::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.translations', 'tr')
            ->addSelect('tr')
            ->orderBy('t.position')
            ->addOrderBy('t.id')
            ->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.translations', 'tr')
            ->addSelect('tr')
            ->where('t.enabled = :enabled')
            ->setParameter('enabled', true)
            ->orderBy('t.position')
            ->addOrderBy('t.id')
            ->getResult();
    }
}
