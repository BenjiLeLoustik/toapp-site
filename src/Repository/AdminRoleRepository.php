<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminRole;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class AdminRoleRepository extends AbstractRepository
{
    protected string $entityClass = AdminRole::class;

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.translations', 't')
            ->addSelect('t')
            ->orderBy('r.position')
            ->addOrderBy('r.id')
            ->getResult();
    }
}
