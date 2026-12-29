<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProductPhoto;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProductPhotoRepository extends AbstractRepository
{
    protected string $entityClass = ProductPhoto::class;
}
