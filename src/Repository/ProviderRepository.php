<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Provider;
use App\Entity\ProviderCategory;
use App\Entity\User;
use App\Helper\StringHelper;
use App\Provider\Enum\ProviderStatus;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ProviderRepository extends AbstractRepository
{
    public const KIND_INTERNAL = 'internal';

    public const KIND_EXTERNAL = 'external';

    protected string $entityClass = Provider::class;

    public function findOneByOwner(User $owner): ?Provider
    {
        return $this->findOneBy(['owner' => $owner]);
    }

    public function isSiretTaken(string $siret, ?Provider $except = null): bool
    {
        $query = $this->createQueryBuilder('p')
            ->select('COUNT(p.id) AS total')
            ->where('p.siret = :siret')
            ->andWhere('p.status != :rejected')
            ->setParameter('siret', $siret)
            ->setParameter('rejected', ProviderStatus::Rejected->value);

        if ($except?->getId() !== null) {
            $query->andWhere('p.id != :except')->setParameter('except', $except->getId());
        }

        return (int) $query->getSingleScalarResult() > 0;
    }

    public function countPending(): int
    {
        return $this->count(['status' => ProviderStatus::Pending]);
    }

    public function countByCategory(): array
    {
        $rows = $this->createQueryBuilder('p')
            ->join('p.categories', 'c')
            ->select('c.id AS category', 'COUNT(p.id) AS total')
            ->groupBy('c.id')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'category'));
    }

    public function countForCategory(ProviderCategory $category): int
    {
        return (int) $this->createQueryBuilder('p')
            ->join('p.categories', 'c')
            ->select('COUNT(p.id) AS total')
            ->where('c.id = :category')
            ->setParameter('category', $category->getId())
            ->getSingleScalarResult();
    }

    public function findCovering(float $latitude, array $categoryIds): array
    {
        $query = $this->createQueryBuilder('p')
            ->leftJoin('p.owner', 'owner')
            ->addSelect('owner')
            ->leftJoin('p.city', 'city')
            ->addSelect('city')
            ->where('p.status = :approved')
            ->andWhere('p.latitude IS NOT NULL')
            ->andWhere('p.longitude IS NOT NULL')
            ->andWhere('ABS(p.latitude - :latitude) * 110 <= p.radius')
            ->setParameter('approved', ProviderStatus::Approved->value)
            ->setParameter('latitude', $latitude);

        if ($categoryIds !== []) {
            $query
                ->join('p.categories', 'c')
                ->andWhere('c.id IN (:categories)')
                ->setParameter('categories', $categoryIds);
        }

        $covering = [];

        foreach ($query->getResult() as $provider) {
            $covering[$provider->getId()] = $provider;
        }

        return $covering;
    }

    public function lock(Provider $provider): void
    {
        $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `provider` WHERE `id` = :id FOR UPDATE',
            ['id' => $provider->getId()]
        );
    }

    public function createSearchQuery(string $query, ?ProviderStatus $status, ?int $category, ?string $kind): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->leftJoin('p.owner', 'owner')
            ->addSelect('owner')
            ->leftJoin('p.city', 'city')
            ->addSelect('city')
            ->orderBy('p.submittedAt', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('p.name LIKE :query OR p.legalName LIKE :query OR p.siret LIKE :query OR owner.email LIKE :query OR CONCAT(owner.firstName, \' \', owner.lastName) LIKE :query OR city.name LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('p.status = :status')
                ->setParameter('status', $status->value);
        }

        if ($category !== null) {
            $queryBuilder
                ->join('p.categories', 'category')
                ->andWhere('category.id = :category')
                ->setParameter('category', $category);
        }

        if ($kind === self::KIND_INTERNAL || $kind === self::KIND_EXTERNAL) {
            $queryBuilder
                ->andWhere('p.internal = :internal')
                ->setParameter('internal', $kind === self::KIND_INTERNAL);
        }

        return $queryBuilder;
    }
}
