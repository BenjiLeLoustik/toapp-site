<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HelpSearch;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class HelpSearchRepository extends AbstractRepository
{
    protected string $entityClass = HelpSearch::class;

    public function record(string $term, int $results): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'INSERT INTO help_search (term, searches, results, searched_at) VALUES (?, 1, ?, ?)
            ON DUPLICATE KEY UPDATE searches = searches + 1, results = VALUES(results), searched_at = VALUES(searched_at)',
            [$term, $results, date('Y-m-d H:i:s')],
        );
    }

    public function findTop(bool $found, int $limit): array
    {
        return $this->createQueryBuilder('s')
            ->where($found ? 's.results > 0' : 's.results = 0')
            ->orderBy('s.searches', 'DESC')
            ->addOrderBy('s.searchedAt', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function deleteOlderThan(DateTimeImmutable $date): int
    {
        return $this->getOrm()->getConnection()->executeStatement(
            'DELETE FROM help_search WHERE searched_at < ?',
            [$date->format('Y-m-d H:i:s')],
        );
    }
}
