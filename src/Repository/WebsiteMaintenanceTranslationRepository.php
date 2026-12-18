<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteMaintenanceTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteMaintenanceTranslationRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteMaintenanceTranslation::class;
}
