<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MembershipPlanTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class MembershipPlanTranslationRepository extends AbstractRepository
{
    protected string $entityClass = MembershipPlanTranslation::class;
}
