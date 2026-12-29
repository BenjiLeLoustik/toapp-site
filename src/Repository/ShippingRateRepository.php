<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ShippingRate;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ShippingRateRepository extends AbstractRepository
{
    protected string $entityClass = ShippingRate::class;
}
