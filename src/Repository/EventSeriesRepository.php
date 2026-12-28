<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EventSeries;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventSeriesRepository extends AbstractRepository
{
    protected string $entityClass = EventSeries::class;
}
