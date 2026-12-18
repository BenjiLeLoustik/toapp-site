<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteConfigTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteConfigTranslationRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteConfigTranslation::class;
}
