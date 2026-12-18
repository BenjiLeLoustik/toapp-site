<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ArticleTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ArticleTranslationRepository extends AbstractRepository
{
    protected string $entityClass = ArticleTranslation::class;
}
