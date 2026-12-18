<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserVote;
use App\Helper\StringHelper;
use App\Profile\Enum\UserVoteType;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class UserVoteRepository extends AbstractRepository
{
    protected string $entityClass = UserVote::class;

    public function findVote(User $author, User $target, UserVoteType $type): ?UserVote
    {
        return $this->findOneBy([
            'author' => $author,
            'target' => $target,
            'type' => $type,
        ]);
    }

    public function createSearchQuery(string $query, array $ratings): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('v')
            ->leftJoin('v.author', 'author')
            ->addSelect('author')
            ->leftJoin('v.target', 'target')
            ->addSelect('target')
            ->leftJoin('v.event', 'event')
            ->addSelect('event')
            ->where('v.type = :type')
            ->setParameter('type', UserVoteType::Trust->value)
            ->orderBy('v.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(v.comment LIKE :query OR CONCAT(author.firstName, \' \', author.lastName) LIKE :query OR CONCAT(target.firstName, \' \', target.lastName) LIKE :query)')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($ratings !== []) {
            $queryBuilder->andWhere('v.rating IN (:ratings)')->setParameter('ratings', $ratings);
        }

        return $queryBuilder;
    }

    public function findReviews(User $target, int $limit): array
    {
        return $this->createQueryBuilder('v')
            ->leftJoin('v.author', 'a')
            ->addSelect('a')
            ->leftJoin('v.event', 'e')
            ->addSelect('e')
            ->where('v.target = :target')
            ->andWhere('v.type = :type')
            ->setParameter('target', $target)
            ->setParameter('type', UserVoteType::Trust->value)
            ->orderBy('v.id', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function countLikes(User $target): int
    {
        return $this->count(['target' => $target, 'type' => UserVoteType::Popularity]);
    }

    public function findTrust(array $targetIds): array
    {
        if ($targetIds === []) {
            return [];
        }

        $rows = $this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT v.`target_id` AS target, AVG(v.`average`) AS average, COUNT(*) AS authors, SUM(v.`total`) AS reviews'
            . ' FROM (SELECT `target_id`, AVG(`rating`) AS average, COUNT(*) AS total FROM `user_vote`'
            . ' WHERE `type` = :type AND `rating` IS NOT NULL AND `target_id` IN (' . implode(', ', array_map('intval', $targetIds)) . ')'
            . ' GROUP BY `target_id`, `author_id`) v GROUP BY v.`target_id`',
            ['type' => UserVoteType::Trust->value],
        );
        $trust = [];

        foreach ($rows as $row) {
            $trust[(int) $row['target']] = [
                'average' => (float) $row['average'],
                'authors' => (int) $row['authors'],
                'reviews' => (int) $row['reviews'],
            ];
        }

        return $trust;
    }
}
