<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ArticleCategoryTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ArticleCategoryTranslationRepository extends AbstractRepository
{
    protected string $entityClass = ArticleCategoryTranslation::class;
}
