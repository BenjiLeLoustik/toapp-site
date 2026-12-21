<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProviderCategoryTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProviderCategoryTranslationRepository extends AbstractRepository
{
    protected string $entityClass = ProviderCategoryTranslation::class;
}
