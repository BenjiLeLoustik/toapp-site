<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Establishment;
use App\Entity\EstablishmentAmenity;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentAmenityRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentAmenity::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.translations', 'tr')
            ->addSelect('tr')
            ->orderBy('t.position')
            ->addOrderBy('t.id')
            ->getResult();
    }

    public function findSelected(Establishment $establishment): array
    {
        $ids = array_map(static fn (EstablishmentAmenity $amenity): int => (int) $amenity->getId(), iterator_to_array($establishment->getAmenities(), false));

        if ($ids === []) {
            return [];
        }

        return $this->createQueryBuilder('t')
            ->leftJoin('t.translations', 'tr')
            ->addSelect('tr')
            ->where('t.id IN (:ids)')
            ->setParameter('ids', $ids)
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
