<?php

declare(strict_types=1);

namespace App\Repository\Trait;

use App\Website\Period\PeriodSlot;
use NeoPHP\Package\Orm\Query\QueryBuilder;

trait PeriodSlotTrait
{
    private function startingIn(QueryBuilder $queryBuilder, string $field, ?PeriodSlot $slot): QueryBuilder
    {
        if ($slot === null) {
            return $queryBuilder;
        }

        $range = $slot->getRange();
        $time = sprintf('TIME(COALESCE(CONVERT_TZ(%1$s, :storageZone, :displayZone), %1$s))', $field);

        return $queryBuilder
            ->andWhere(sprintf('(%1$s >= :slotStart %2$s %1$s < :slotEnd)', $time, $range->isOvernight() ? 'OR' : 'AND'))
            ->setParameter('storageZone', date_default_timezone_get())
            ->setParameter('displayZone', $slot->getTimezone())
            ->setParameter('slotStart', $range->getStart() . ':00')
            ->setParameter('slotEnd', $range->getEnd() . ':00');
    }
}
