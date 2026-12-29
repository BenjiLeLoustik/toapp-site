<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Expense;
use App\Expense\Enum\ExpenseCategory;
use App\Expense\Enum\ExpenseRecurrence;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ExpenseRepository extends AbstractRepository
{
    protected string $entityClass = Expense::class;

    public function createSearchQuery(string $query, ?ExpenseCategory $category, ?ExpenseRecurrence $recurrence, ?DateTimeImmutable $since): QueryBuilder
    {
        $builder = $this->createQueryBuilder('e')
            ->orderBy('e.spentOn', 'DESC')
            ->addOrderBy('e.id', 'DESC');

        if ($query !== '') {
            $builder->andWhere('e.name LIKE :query')->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($category !== null) {
            $builder->andWhere('e.category = :category')->setParameter('category', $category->value);
        }

        if ($recurrence !== null) {
            $builder->andWhere('e.recurrence = :recurrence')->setParameter('recurrence', $recurrence->value);
        }

        if ($since !== null) {
            $builder->andWhere('e.spentOn >= :since')->setParameter('since', $since->format('Y-m-d'));
        }

        return $builder;
    }
}
