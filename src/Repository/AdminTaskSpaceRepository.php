<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminTaskSpace;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class AdminTaskSpaceRepository extends AbstractRepository
{
    protected string $entityClass = AdminTaskSpace::class;

    private const ORDER = ['position' => 'ASC', 'id' => 'ASC'];

    public function findOrdered(): array
    {
        return $this->findBy([], self::ORDER);
    }
}
