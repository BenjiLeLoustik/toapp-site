<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ArticleCategory;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ArticleCategoryRepository extends AbstractRepository
{
    protected string $entityClass = ArticleCategory::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.translations', 't')
            ->addSelect('t')
            ->orderBy('c.position')
            ->addOrderBy('c.id')
            ->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.translations', 't')
            ->addSelect('t')
            ->where('c.enabled = :enabled')
            ->setParameter('enabled', true)
            ->orderBy('c.position')
            ->addOrderBy('c.id')
            ->getResult();
    }
}
