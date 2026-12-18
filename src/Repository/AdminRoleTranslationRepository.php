<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminRoleTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class AdminRoleTranslationRepository extends AbstractRepository
{
    protected string $entityClass = AdminRoleTranslation::class;
}
