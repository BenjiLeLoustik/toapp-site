<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HelpArticle;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class HelpArticleRepository extends AbstractRepository
{
    protected string $entityClass = HelpArticle::class;

    public function findAllForAdmin(): array
    {
        return $this->createListQuery()->getResult();
    }

    public function findVisible(): array
    {
        return $this->createVisibleQuery()->getResult();
    }

    public function findOneBySlug(string $slug, string $locale): ?HelpArticle
    {
        return $this->findOneBySlugAndLocale($slug, $locale) ?? $this->findOneBySlugAndLocale($slug, null);
    }

    public function countByCategory(): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('a.category AS category', 'COUNT(a.id) AS total')
            ->groupBy('a.category')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'category'));
    }

    private function findOneBySlugAndLocale(string $slug, ?string $locale): ?HelpArticle
    {
        $queryBuilder = $this->createListQuery()
            ->join('a.translations', 'matched')
            ->where('matched.slug = :slug')
            ->setParameter('slug', $slug);

        if ($locale !== null) {
            $queryBuilder->andWhere('matched.locale = :locale')->setParameter('locale', $locale);
        }

        return $queryBuilder->getResult()[0] ?? null;
    }

    private function createVisibleQuery(): QueryBuilder
    {
        return $this->createListQuery()
            ->where('a.enabled = :enabled')
            ->andWhere('c.enabled = :enabled')
            ->setParameter('enabled', true);
    }

    private function createListQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->innerJoin('a.category', 'c')
            ->addSelect('c')
            ->leftJoin('c.translations', 'ct')
            ->addSelect('ct')
            ->leftJoin('a.translations', 't')
            ->addSelect('t')
            ->orderBy('c.position')
            ->addOrderBy('a.position')
            ->addOrderBy('a.id');
    }
}
