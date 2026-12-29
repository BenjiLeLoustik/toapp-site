<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProductCategoryTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProductCategoryTranslationRepository extends AbstractRepository
{
    protected string $entityClass = ProductCategoryTranslation::class;
}
