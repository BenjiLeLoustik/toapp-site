<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HelpArticleTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class HelpArticleTranslationRepository extends AbstractRepository
{
    protected string $entityClass = HelpArticleTranslation::class;
}
