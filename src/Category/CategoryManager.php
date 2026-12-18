<?php

declare(strict_types=1);

namespace App\Category;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class CategoryManager
{
    public function __construct(
        private CategoryRepository $categories,
        private EventRepository $events,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): Category
    {
        return $this->categories->find($id) ?? throw new NotFoundException('category.not_found');
    }

    public function create(array $data): Category
    {
        $category = (new Category())->setPosition($this->sorter->next($this->categories));

        $this->applyTranslation($category, $this->locales->source(), $data);
        $this->applySettings($category, $data);
        $this->categories->save($category, true);

        return $category;
    }

    public function settings(Category $category): array
    {
        return [
            'icon' => $category->getIcon(),
            'enabled' => $category->isEnabled(),
        ];
    }

    public function updateSettings(Category $category, array $data): void
    {
        $this->applySettings($category, $data);
        $this->categories->save($category, true);
    }

    public function translation(Category $category, string $locale): array
    {
        $translation = $category->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
            'description' => $translation?->getDescription(),
        ];
    }

    public function saveTranslation(Category $category, string $locale, array $data): void
    {
        $this->applyTranslation($category, $locale, $data);
        $this->categories->save($category, true);
    }

    public function removeTranslation(Category $category, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $category->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $category->removeTranslation($translation);
        $this->categories->save($category, true);
    }

    public function delete(Category $category): void
    {
        if ($this->events->count(['category' => $category]) > 0) {
            throw new BadRequestException('category.in_use');
        }

        $this->categories->delete($category, true);
    }

    private function applyTranslation(Category $category, string $locale, array $data): void
    {
        $category->getOrCreateTranslation($locale)
            ->setName((string) $data['name'])
            ->setDescription($data['description'] ?? null);
    }

    private function applySettings(Category $category, array $data): void
    {
        $category
            ->setIcon((string) $data['icon'])
            ->setEnabled((bool) $data['enabled']);
    }
}
