<?php

declare(strict_types=1);

namespace App\Article;

use App\Entity\ArticleCategory;
use App\Repository\ArticleCategoryRepository;
use App\Repository\ArticleRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class ArticleCategoryManager
{
    public function __construct(
        private ArticleCategoryRepository $categories,
        private ArticleRepository $articles,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): ArticleCategory
    {
        return $this->categories->find($id) ?? throw new NotFoundException('article.category_not_found');
    }

    public function create(array $data): ArticleCategory
    {
        $category = (new ArticleCategory())->setPosition($this->sorter->next($this->categories));

        $this->applyTranslation($category, $this->locales->source(), $data);
        $this->applySettings($category, $data);
        $this->categories->save($category, true);

        return $category;
    }

    public function settings(ArticleCategory $category): array
    {
        return [
            'enabled' => $category->isEnabled(),
        ];
    }

    public function updateSettings(ArticleCategory $category, array $data): void
    {
        $this->applySettings($category, $data);
        $this->categories->save($category, true);
    }

    public function translation(ArticleCategory $category, string $locale): array
    {
        $translation = $category->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
        ];
    }

    public function saveTranslation(ArticleCategory $category, string $locale, array $data): void
    {
        $this->applyTranslation($category, $locale, $data);
        $this->categories->save($category, true);
    }

    public function removeTranslation(ArticleCategory $category, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $category->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $category->removeTranslation($translation);
        $this->categories->save($category, true);
    }

    public function delete(ArticleCategory $category): void
    {
        if ($this->articles->count(['category' => $category]) > 0) {
            throw new BadRequestException('article.category_in_use');
        }

        $this->categories->delete($category, true);
    }

    private function applyTranslation(ArticleCategory $category, string $locale, array $data): void
    {
        $category->getOrCreateTranslation($locale)
            ->setName((string) $data['name']);
    }

    private function applySettings(ArticleCategory $category, array $data): void
    {
        $category
            ->setEnabled((bool) $data['enabled']);
    }
}
