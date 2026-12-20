<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EstablishmentPrice;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentPriceRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentPrice::class;
}
