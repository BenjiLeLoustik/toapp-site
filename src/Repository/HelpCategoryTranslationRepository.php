<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HelpCategoryTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class HelpCategoryTranslationRepository extends AbstractRepository
{
    protected string $entityClass = HelpCategoryTranslation::class;
}
