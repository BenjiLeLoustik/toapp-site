<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Establishment;
use App\Entity\EstablishmentReview;
use App\Entity\User;
use App\Helper\StringHelper;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EstablishmentReviewRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentReview::class;

    public function findForEstablishment(Establishment $establishment, ?int $limit = null): array
    {
        $query = $this->createQueryBuilder('r')
            ->leftJoin('r.author', 'a')
            ->addSelect('a')
            ->where('r.establishment = :establishment')
            ->andWhere('a.deletedAt IS NULL')
            ->setParameter('establishment', $establishment)
            ->orderBy('r.id', 'DESC');

        if ($limit !== null) {
            $query->setMaxResults($limit);
        }

        return $query->getResult();
    }

    public function findOneByAuthor(Establishment $establishment, User $author): ?EstablishmentReview
    {
        return $this->findOneBy(['establishment' => $establishment, 'author' => $author]);
    }

    public function summary(Establishment $establishment): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.rating AS rating', 'COUNT(r.id) AS total')
            ->leftJoin('r.author', 'a')
            ->where('r.establishment = :establishment')
            ->andWhere('a.deletedAt IS NULL')
            ->setParameter('establishment', $establishment)
            ->groupBy('r.rating')
            ->getScalarResult();

        $counts = array_fill_keys(range(EstablishmentReview::MAX_RATING, EstablishmentReview::MIN_RATING), 0);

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

    public function createSearchQuery(string $query, array $ratings): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.author', 'author')
            ->addSelect('author')
            ->leftJoin('r.establishment', 'establishment')
            ->addSelect('establishment')
            ->orderBy('r.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(r.comment LIKE :query OR r.reply LIKE :query OR establishment.name LIKE :query OR CONCAT(author.firstName, \' \', author.lastName) LIKE :query)')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($ratings !== []) {
            $queryBuilder->andWhere('r.rating IN (:ratings)')->setParameter('ratings', $ratings);
        }

        return $queryBuilder;
    }
}
