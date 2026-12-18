<?php

declare(strict_types=1);

namespace App\Repository\Trait;

use DateTimeImmutable;
use NeoPHP\Package\Orm\Query\QueryBuilder;

trait DailyCountTrait
{
    private function countByDay(QueryBuilder $queryBuilder, string $date, string $counted, DateTimeImmutable $since): array
    {
        $day = 'SUBSTRING(' . $date . ', 1, 10)';
        $rows = $queryBuilder
            ->select($day . ' AS day', 'COUNT(' . $counted . ') AS total')
            ->andWhere($date . ' >= :since')
            ->setParameter('since', $since)
            ->groupBy($day)
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'day'));
    }
}
