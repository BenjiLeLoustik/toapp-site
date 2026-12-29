<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\ProductCategory;
use App\Repository\ProductCategoryRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class ProductCategoryManager
{
    public function __construct(
        private ProductCategoryRepository $categories,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): ProductCategory
    {
        return $this->categories->find($id) ?? throw new NotFoundException('store.category_not_found');
    }

    public function create(array $data): ProductCategory
    {
        $category = (new ProductCategory())->setPosition($this->sorter->next($this->categories));
        $category->getOrCreateTranslation($this->locales->source())->setName((string) $data['name']);
        $this->updateSettings($category, $data);

        return $category;
    }

    public function settings(ProductCategory $category): array
    {
        return [
            'icon' => $category->getIcon(),
            'enabled' => $category->isEnabled(),
        ];
    }

    public function updateSettings(ProductCategory $category, array $data): void
    {
        $this->categories->save(
            $category
                ->setIcon((string) $data['icon'])
                ->setEnabled((bool) $data['enabled']),
            true,
        );
    }

    public function translation(ProductCategory $category, string $locale): array
    {
        return [
            'name' => $category->getTranslation($locale)?->getName(),
        ];
    }

    public function saveTranslation(ProductCategory $category, string $locale, array $data): void
    {
        $category->getOrCreateTranslation($locale)->setName((string) $data['name']);
        $this->categories->save($category, true);
    }

    public function removeTranslation(ProductCategory $category, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $category->removeTranslation($category->getTranslation($locale) ?? throw new NotFoundException('locale.not_found'));
        $this->categories->save($category, true);
    }

    public function delete(ProductCategory $category): void
    {
        $this->categories->delete($category, true);
    }
}
