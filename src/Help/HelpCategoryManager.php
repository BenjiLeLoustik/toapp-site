<?php

declare(strict_types=1);

namespace App\Help;

use App\Entity\HelpCategory;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpCategoryRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class HelpCategoryManager
{
    public function __construct(
        private HelpCategoryRepository $categories,
        private HelpArticleRepository $articles,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): HelpCategory
    {
        return $this->categories->find($id) ?? throw new NotFoundException('help.category_not_found');
    }

    public function create(array $data): HelpCategory
    {
        $category = (new HelpCategory())->setPosition($this->sorter->next($this->categories));

        $this->applyTranslation($category, $this->locales->source(), $data);
        $this->applySettings($category, $data);
        $this->categories->save($category, true);

        return $category;
    }

    public function settings(HelpCategory $category): array
    {
        return [
            'icon' => $category->getIcon(),
            'enabled' => $category->isEnabled(),
        ];
    }

    public function updateSettings(HelpCategory $category, array $data): void
    {
        $this->applySettings($category, $data);
        $this->categories->save($category, true);
    }

    public function translation(HelpCategory $category, string $locale): array
    {
        $translation = $category->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
            'description' => $translation?->getDescription(),
        ];
    }

    public function saveTranslation(HelpCategory $category, string $locale, array $data): void
    {
        $this->applyTranslation($category, $locale, $data);
        $this->categories->save($category, true);
    }

    public function removeTranslation(HelpCategory $category, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $category->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $category->removeTranslation($translation);
        $this->categories->save($category, true);
    }

    public function delete(HelpCategory $category): void
    {
        if ($this->articles->count(['category' => $category]) > 0) {
            throw new BadRequestException('help.category_in_use');
        }

        $this->categories->delete($category, true);
    }

    private function applyTranslation(HelpCategory $category, string $locale, array $data): void
    {
        $category->getOrCreateTranslation($locale)
            ->setName((string) $data['name'])
            ->setDescription($data['description'] ?? null);
    }

    private function applySettings(HelpCategory $category, array $data): void
    {
        $category
            ->setIcon((string) $data['icon'])
            ->setEnabled((bool) $data['enabled']);
    }
}
