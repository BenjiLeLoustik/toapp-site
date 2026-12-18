<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use NeoPHP\Package\Orm\Query\QueryBuilder;

class Paginator
{
    public const PER_PAGE = 25;

    public function paginate(QueryBuilder $queryBuilder, int $number, int $perPage = self::PER_PAGE): Page
    {
        $total = (int) (clone $queryBuilder)
            ->select(sprintf('COUNT(%s.id)', $queryBuilder->getRootAlias()))
            ->getSingleScalarResult();
        $count = max(1, (int) ceil($total / $perPage));
        $number = min(max(1, $number), $count);

        return new Page(
            $queryBuilder->setMaxResults($perPage)->setFirstResult(($number - 1) * $perPage)->getResult(),
            $number,
            $count,
            $total,
        );
    }
}
