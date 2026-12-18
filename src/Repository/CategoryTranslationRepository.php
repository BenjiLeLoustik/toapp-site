<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CategoryTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class CategoryTranslationRepository extends AbstractRepository
{
    protected string $entityClass = CategoryTranslation::class;
}
