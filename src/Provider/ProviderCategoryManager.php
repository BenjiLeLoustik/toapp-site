<?php

declare(strict_types=1);

namespace App\Provider;

use App\Entity\ProviderCategory;
use App\Repository\ProviderCategoryRepository;
use App\Repository\ProviderRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class ProviderCategoryManager
{
    public function __construct(
        private ProviderCategoryRepository $categories,
        private ProviderRepository $providers,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): ProviderCategory
    {
        return $this->categories->find($id) ?? throw new NotFoundException('provider_category.not_found');
    }

    public function create(array $data): ProviderCategory
    {
        $category = (new ProviderCategory())->setPosition($this->sorter->next($this->categories));

        $this->applyTranslation($category, $this->locales->source(), $data);
        $this->applySettings($category, $data);
        $this->categories->save($category, true);

        return $category;
    }

    public function settings(ProviderCategory $category): array
    {
        return [
            'icon' => $category->getIcon(),
            'enabled' => $category->isEnabled(),
        ];
    }

    public function updateSettings(ProviderCategory $category, array $data): void
    {
        $this->applySettings($category, $data);
        $this->categories->save($category, true);
    }

    public function translation(ProviderCategory $category, string $locale): array
    {
        return [
            'name' => $category->getTranslation($locale)?->getName(),
        ];
    }

    public function saveTranslation(ProviderCategory $category, string $locale, array $data): void
    {
        $this->applyTranslation($category, $locale, $data);
        $this->categories->save($category, true);
    }

    public function removeTranslation(ProviderCategory $category, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $category->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $category->removeTranslation($translation);
        $this->categories->save($category, true);
    }

    public function delete(ProviderCategory $category): void
    {
        if ($this->providers->countForCategory($category) > 0) {
            throw new BadRequestException('provider_category.in_use');
        }

        $this->categories->delete($category, true);
    }

    private function applyTranslation(ProviderCategory $category, string $locale, array $data): void
    {
        $category->getOrCreateTranslation($locale)->setName((string) $data['name']);
    }

    private function applySettings(ProviderCategory $category, array $data): void
    {
        $category
            ->setIcon((string) $data['icon'])
            ->setEnabled((bool) $data['enabled']);
    }
}
