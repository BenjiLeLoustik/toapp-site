<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Provider;
use App\Entity\ProviderReview;
use App\Entity\ServiceRequest;
use App\Helper\StringHelper;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ProviderReviewRepository extends AbstractRepository
{
    protected string $entityClass = ProviderReview::class;

    public function findOneByRequest(ServiceRequest $request): ?ProviderReview
    {
        return $this->findOneBy(['request' => $request]);
    }

    public function findForProvider(Provider $provider, ?int $limit = null): array
    {
        $query = $this->createQueryBuilder('r')
            ->leftJoin('r.author', 'a')
            ->addSelect('a')
            ->where('r.provider = :provider')
            ->andWhere('a.deletedAt IS NULL')
            ->setParameter('provider', $provider)
            ->orderBy('r.id', 'DESC');

        if ($limit !== null) {
            $query->setMaxResults($limit);
        }

        return $query->getResult();
    }

    public function summary(Provider $provider): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.rating AS rating', 'COUNT(r.id) AS total')
            ->leftJoin('r.author', 'a')
            ->where('r.provider = :provider')
            ->andWhere('a.deletedAt IS NULL')
            ->setParameter('provider', $provider)
            ->groupBy('r.rating')
            ->getScalarResult();

        $counts = array_fill_keys(range(ProviderReview::MAX_RATING, ProviderReview::MIN_RATING), 0);

        foreach ($rows as $row) {
            $counts[(int) $row['rating']] = (int) $row['total'];
        }

        $total = array_sum($counts);
        $sum = 0;

        foreach ($counts as $rating => $count) {
            $sum += $rating * $count;
        }

        return [
            'total' => $total,
            'average' => $total === 0 ? null : round($sum / $total, 1),
            'counts' => $counts,
        ];
    }

    public function ratings(array $providerIds): array
    {
        if ($providerIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('r')
            ->select('r.provider AS provider', 'AVG(r.rating) AS average', 'COUNT(r.id) AS total')
            ->leftJoin('r.author', 'a')
            ->where('r.provider IN (:providers)')
            ->andWhere('a.deletedAt IS NULL')
            ->setParameter('providers', $providerIds)
            ->groupBy('r.provider')
            ->getScalarResult();
        $ratings = [];

        foreach ($rows as $row) {
            $ratings[(int) $row['provider']] = ['average' => round((float) $row['average'], 1), 'total' => (int) $row['total']];
        }

        return $ratings;
    }

    public function createSearchQuery(string $query, array $ratings): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.author', 'author')
            ->addSelect('author')
            ->leftJoin('r.provider', 'provider')
            ->addSelect('provider')
            ->orderBy('r.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(r.comment LIKE :query OR r.reply LIKE :query OR provider.name LIKE :query OR CONCAT(author.firstName, \' \', author.lastName) LIKE :query)')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($ratings !== []) {
            $queryBuilder->andWhere('r.rating IN (:ratings)')->setParameter('ratings', $ratings);
        }

        return $queryBuilder;
    }
}
