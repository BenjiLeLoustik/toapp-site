<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EstablishmentAmenityTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentAmenityTranslationRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentAmenityTranslation::class;
}
