<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EstablishmentPhoto;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EstablishmentPhotoRepository extends AbstractRepository
{
    protected string $entityClass = EstablishmentPhoto::class;
}
