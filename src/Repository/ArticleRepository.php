<?php

declare(strict_types=1);

namespace App\Repository;

use App\Article\Enum\ArticleStatus;
use App\Entity\Article;
use App\Entity\ArticleCategory;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ArticleRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = Article::class;

    public function findOneBySlug(string $slug, string $locale): ?Article
    {
        return $this->findOneBySlugAndLocale($slug, $locale) ?? $this->findOneBySlugAndLocale($slug, null);
    }

    public function findLatest(int $limit, ?Article $except = null): array
    {
        $queryBuilder = $this->createPublishedQueryBuilder('a')
            ->orderBy('a.publishedAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit);

        if ($except !== null) {
            $queryBuilder
                ->andWhere('a.id != :except')
                ->setParameter('except', $except->getId());
        }

        return $queryBuilder->getResult();
    }

    public function findLatestIds(int $limit): array
    {
        $rows = $this->createPublishedQueryBuilder('a')
            ->select('a.id AS id')
            ->orderBy('a.publishedAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'id'));
    }

    public function findForCards(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $articles = $this->createQueryBuilder('a')
            ->leftJoin('a.translations', 'translation')->addSelect('translation')
            ->leftJoin('a.category', 'category')->addSelect('category')
            ->leftJoin('category.translations', 'categoryTranslation')->addSelect('categoryTranslation')
            ->where('a.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getResult();

        $ranks = array_flip(array_values($ids));
        usort($articles, static fn (Article $a, Article $b): int => ($ranks[$a->getId()] ?? PHP_INT_MAX) <=> ($ranks[$b->getId()] ?? PHP_INT_MAX));

        return $articles;
    }

    public function findPublished(?ArticleCategory $category, int $limit, int $offset): array
    {
        return $this->filterByCategory($this->createPublishedQueryBuilder('a'), $category)
            ->orderBy('a.publishedAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getResult();
    }

    public function countPublished(?ArticleCategory $category): int
    {
        return (int) $this->filterByCategory($this->createPublishedQueryBuilder('a'), $category)
            ->select('COUNT(a.id)')
            ->getSingleScalarResult();
    }

    public function countPublishedByDay(DateTimeImmutable $since): array
    {
        return $this->countByDay($this->createPublishedQueryBuilder('a'), 'a.publishedAt', 'a.id', $since);
    }

    public function findPublishedCategoryIds(): array
    {
        $rows = $this->createPublishedQueryBuilder('a')
            ->select('a.category AS category', 'COUNT(a.id) AS total')
            ->andWhere('a.category IS NOT NULL')
            ->groupBy('a.category')
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['category'], $rows);
    }

    public function countByCategory(): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('a.category AS category', 'COUNT(a.id) AS total')
            ->where('a.category IS NOT NULL')
            ->groupBy('a.category')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'category'));
    }

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.translations', 't')
            ->addSelect('t')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->getResult();
    }

    private function findOneBySlugAndLocale(string $slug, ?string $locale): ?Article
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->join('a.translations', 'slugMatch')
            ->leftJoin('a.translations', 't')
            ->addSelect('t')
            ->where('slugMatch.slug = :slug')
            ->setParameter('slug', $slug)
            ->orderBy('a.id');

        if ($locale !== null) {
            $queryBuilder
                ->andWhere('slugMatch.locale = :locale')
                ->setParameter('locale', $locale);
        }

        return $queryBuilder->getResult()[0] ?? null;
    }

    private function createPublishedQueryBuilder(string $alias): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->where($alias . '.status = :status')
            ->setParameter('status', ArticleStatus::Published);
    }

    private function filterByCategory(QueryBuilder $queryBuilder, ?ArticleCategory $category): QueryBuilder
    {
        if ($category === null) {
            return $queryBuilder;
        }

        return $queryBuilder
            ->andWhere('a.category = :category')
            ->setParameter('category', $category);
    }

    public function incrementViews(Article $article): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'UPDATE article SET views = views + 1 WHERE id = ?',
            [$article->getId()],
        );

        $article->setViews($article->getViews() + 1);
    }
}
