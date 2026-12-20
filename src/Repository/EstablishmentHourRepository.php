<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EstablishmentHour;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentHourRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentHour::class;
}
