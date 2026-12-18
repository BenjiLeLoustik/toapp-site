<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Category;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class CategoryRepository extends AbstractRepository
{
    protected string $entityClass = Category::class;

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

    public function findOneEnabledBySlug(string $slug, ?string $locale = null): ?Category
    {
        if ($locale !== null) {
            $category = $this->findOneEnabledBySlugAndLocale($slug, $locale);

            if ($category !== null) {
                return $category;
            }
        }

        return $this->findOneEnabledBySlugAndLocale($slug, null);
    }

    private function findOneEnabledBySlugAndLocale(string $slug, ?string $locale): ?Category
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->join('c.translations', 'slugMatch')
            ->leftJoin('c.translations', 't')
            ->addSelect('t')
            ->where('c.enabled = :enabled')
            ->andWhere('slugMatch.slug = :slug')
            ->setParameter('enabled', true)
            ->setParameter('slug', $slug)
            ->orderBy('c.id');

        if ($locale !== null) {
            $queryBuilder
                ->andWhere('slugMatch.locale = :locale')
                ->setParameter('locale', $locale);
        }

        return $queryBuilder->getResult()[0] ?? null;
    }
}
