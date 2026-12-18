<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EventOption;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventOptionRepository extends AbstractRepository
{
    protected string $entityClass = EventOption::class;
}
