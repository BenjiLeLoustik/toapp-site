<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProviderPrice;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProviderPriceRepository extends AbstractRepository
{
    protected string $entityClass = ProviderPrice::class;
}
