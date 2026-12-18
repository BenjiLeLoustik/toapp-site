<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EventReservationOption;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventReservationOptionRepository extends AbstractRepository
{
    protected string $entityClass = EventReservationOption::class;
}
