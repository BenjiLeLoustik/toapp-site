<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProviderPhoto;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProviderPhotoRepository extends AbstractRepository
{
    protected string $entityClass = ProviderPhoto::class;
}
