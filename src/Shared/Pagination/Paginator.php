<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class Paginator
{
    public const PER_PAGE = 25;

    public const SIZES = [10, 25, 50, 100];

    public static function size(Request $request, int $default = self::PER_PAGE): int
    {
        $size = (int) $request->query->getString('limit');

        return in_array($size, self::SIZES, true) ? $size : $default;
    }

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
            $perPage,
        );
    }
}
