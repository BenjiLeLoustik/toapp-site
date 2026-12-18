<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminTaskStatus;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class AdminTaskStatusRepository extends AbstractRepository
{
    protected string $entityClass = AdminTaskStatus::class;

    private const ORDER = ['position' => 'ASC', 'id' => 'ASC'];

    public function findOrdered(): array
    {
        return $this->findBy([], self::ORDER);
    }

    public function findFirst(bool $closed): ?AdminTaskStatus
    {
        return $this->findOneBy(['closed' => $closed], self::ORDER);
    }

    public function countByType(bool $closed): int
    {
        return $this->count(['closed' => $closed]);
    }
}
