<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EstablishmentTypeTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentTypeTranslationRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentTypeTranslation::class;
}
