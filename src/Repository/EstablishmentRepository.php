<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Establishment;
use App\Entity\EstablishmentAmenity;
use App\Entity\User;
use App\Establishment\Enum\EstablishmentStatus;
use App\Helper\StringHelper;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EstablishmentRepository extends AbstractRepository
{
    protected string $entityClass = Establishment::class;

    public function findForOwner(User $owner): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->where('e.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('e.name', 'ASC')
            ->getResult();
    }

    public function findApprovedForOwner(User $owner): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->where('e.owner = :owner')
            ->andWhere('e.status = :status')
            ->setParameter('owner', $owner)
            ->setParameter('status', EstablishmentStatus::Approved->value)
            ->orderBy('e.name', 'ASC')
            ->getResult();
    }

    public function findOneForOwner(int $id, User $owner): ?Establishment
    {
        return $this->findOneBy(['id' => $id, 'owner' => $owner]);
    }

    public function countForOwner(User $owner): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id) AS total')
            ->where('e.owner = :owner')
            ->setParameter('owner', $owner)
            ->getSingleScalarResult();
    }

    public function isSiretTaken(string $siret, ?Establishment $except = null): bool
    {
        $query = $this->createQueryBuilder('e')
            ->select('COUNT(e.id) AS total')
            ->where('e.siret = :siret')
            ->andWhere('e.status != :rejected')
            ->setParameter('siret', $siret)
            ->setParameter('rejected', EstablishmentStatus::Rejected->value);

        if ($except?->getId() !== null) {
            $query->andWhere('e.id != :except')->setParameter('except', $except->getId());
        }

        return (int) $query->getSingleScalarResult() > 0;
    }

    public function countByType(): array
    {
        $rows = $this->createQueryBuilder('e')
            ->select('e.type AS owner', 'COUNT(e.id) AS total')
            ->groupBy('e.type')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'owner'));
    }

    public function countByAmenity(): array
    {
        $rows = $this->createQueryBuilder('e')
            ->join('e.amenities', 'a')
            ->select('a.id AS amenity', 'COUNT(e.id) AS total')
            ->groupBy('a.id')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'amenity'));
    }

    public function countForAmenity(EstablishmentAmenity $amenity): int
    {
        return (int) $this->createQueryBuilder('e')
            ->join('e.amenities', 'a')
            ->select('COUNT(e.id) AS total')
            ->where('a.id = :amenity')
            ->setParameter('amenity', $amenity->getId())
            ->getSingleScalarResult();
    }

    public function countPending(): int
    {
        return $this->count(['status' => EstablishmentStatus::Pending]);
    }

    public function createSearchQuery(string $query, ?EstablishmentStatus $status): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('e')
            ->leftJoin('e.owner', 'owner')
            ->addSelect('owner')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->orderBy('e.submittedAt', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('e.name LIKE :query OR e.legalName LIKE :query OR e.siret LIKE :query OR owner.email LIKE :query OR CONCAT(owner.firstName, \' \', owner.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('e.status = :status')
                ->setParameter('status', $status->value);
        }

        return $queryBuilder;
    }
}
