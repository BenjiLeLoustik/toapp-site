<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProductTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProductTranslationRepository extends AbstractRepository
{
    protected string $entityClass = ProductTranslation::class;
}
