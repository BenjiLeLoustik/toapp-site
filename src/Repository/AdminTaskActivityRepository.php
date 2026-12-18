<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminTask;
use App\Entity\AdminTaskActivity;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class AdminTaskActivityRepository extends AbstractRepository
{
    protected string $entityClass = AdminTaskActivity::class;

    public function findForTask(AdminTask $task): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.author', 'u')
            ->addSelect('u')
            ->where('a.task = :task')
            ->setParameter('task', $task)
            ->orderBy('a.createdAt')
            ->addOrderBy('a.id')
            ->getResult();
    }
}
