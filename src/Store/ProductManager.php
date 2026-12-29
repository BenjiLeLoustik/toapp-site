<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Repository\ProductCategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\ProductVariantRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ContentLocales;
use App\Store\Enum\ProductType;
use App\Wallet\TikoFormatter;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class ProductManager
{
    public const MILLIMETERS = 10;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $products,
        private ProductVariantRepository $variants,
        private ProductCategoryRepository $categories,
        private ProductPhotoManager $photos,
        private ContentLocales $locales,
        private TikoFormatter $formatter,
    ) {
    }

    public function find(int $id): Product
    {
        return $this->products->find($id) ?? throw new NotFoundException('store.product_not_found');
    }

    public function findVisible(string $slug, bool $team): Product
    {
        $product = $this->products->findOneBy(['slug' => $slug]);

        if ($product === null || (!$product->isEnabled() && !$team)) {
            throw new NotFoundException('store.product_not_found');
        }

        return $product;
    }

    public function create(array $data): array
    {
        $errors = $this->validate($data);

        if ($errors !== []) {
            return [null, $errors];
        }

        $product = new Product();
        $this->applyTranslation($product, $this->locales->source(), $data);
        $this->applySettings($product, $data);
        $product->addVariant((new ProductVariant())->setStock($this->integer($data['stock'] ?? null)));
        $this->products->save($product, true);

        return [$product, []];
    }

    public function settings(Product $product): array
    {
        return [
            'type' => $product->getType()->value,
            'category' => $product->getCategory()?->getId(),
            'price' => $this->decimal($product->getPrice(), 100),
            'weight' => $product->getWeight(),
            'length' => $this->decimal($product->getLength(), self::MILLIMETERS),
            'width' => $this->decimal($product->getWidth(), self::MILLIMETERS),
            'height' => $this->decimal($product->getHeight(), self::MILLIMETERS),
            'maxPerOrder' => $product->getMaxPerOrder(),
            'featured' => $product->isFeatured(),
            'enabled' => $product->isEnabled(),
        ];
    }

    public function updateSettings(Product $product, array $data): array
    {
        $errors = $this->validate($data);

        if ($errors === []) {
            $this->applySettings($product, $data);
            $this->products->save($product, true);
        }

        return $errors;
    }

    public function translation(Product $product, string $locale): array
    {
        $translation = $product->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
            'description' => $translation?->getDescription(),
            'details' => $translation?->getDetails(),
        ];
    }

    public function saveTranslation(Product $product, string $locale, array $data): void
    {
        $this->applyTranslation($product, $locale, $data);
        $this->products->save($product, true);
    }

    public function removeTranslation(Product $product, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $product->removeTranslation($product->getTranslation($locale) ?? throw new NotFoundException('locale.not_found'));
        $this->products->save($product, true);
    }

    public function variants(Product $product): array
    {
        $rows = [];

        foreach ($product->getVariants() as $variant) {
            $rows[$variant->getId()] = [
                'id' => (string) $variant->getId(),
                'known' => $variant->getStock() === null ? '' : (string) $variant->getStock(),
                'size' => $variant->getSize(),
                'colorName' => $variant->getColorName(),
                'colorHex' => $variant->getColorHex() ?? '#000000',
                'sku' => $variant->getSku(),
                'price' => $this->decimal($variant->getPrice(), 100),
                'weight' => $variant->getWeight(),
                'stock' => $variant->getStock(),
                'enabled' => $variant->isEnabled(),
            ];
        }

        return ['variants' => $rows];
    }

    public function updateVariants(Product $product, array $data): array
    {
        $rows = array_values((array) ($data['variants'] ?? []));
        $labels = array_map(fn (array $row): string => mb_strtolower($this->text($row['colorName'] ?? null) . '|' . $this->text($row['size'] ?? null)), $rows);

        if (count(array_unique($labels)) !== count($labels)) {
            return ['variants' => 'admin.variant_duplicate'];
        }

        $this->entityManager->transactional(function () use ($product, $rows): void {
            $existing = [];

            foreach ($product->getVariants() as $variant) {
                $existing[$variant->getId()] = $variant;
            }

            $this->variants->lock(array_keys($existing));

            foreach ($rows as $position => $row) {
                $id = (int) ($row['id'] ?? 0);
                $variant = $existing[$id] ?? new ProductVariant();
                $color = $this->text($row['colorName'] ?? null);

                $variant
                    ->setSize($this->text($row['size'] ?? null))
                    ->setColorName($color)
                    ->setColorHex($color === null ? null : (string) $row['colorHex'])
                    ->setSku($this->text($row['sku'] ?? null))
                    ->setPrice(($row['price'] ?? null) === null ? null : $this->formatter->toMinor($row['price']))
                    ->setWeight($product->isPhysical() ? $this->integer($row['weight'] ?? null) : null)
                    ->setStock($this->stock($variant, $row))
                    ->setEnabled((bool) $row['enabled'])
                    ->setPosition($position);

                if (isset($existing[$id])) {
                    unset($existing[$id]);
                } else {
                    $product->addVariant($variant);
                }
            }

            foreach ($existing as $variant) {
                $product->removeVariant($variant);
            }

            $this->products->save($product, true);
        });

        return [];
    }

    public function toggle(Product $product, bool $enabled): void
    {
        $this->products->save($product->setEnabled($enabled), true);
    }

    public function delete(Product $product): void
    {
        $paths = array_map(static fn ($photo): string => $photo->getPath(), iterator_to_array($product->getPhotos(), false));
        $this->products->delete($product, true);
        $this->photos->forget($paths);
    }

    private function stock(ProductVariant $variant, array $row): ?int
    {
        $stock = $this->integer($row['stock'] ?? null);
        $current = $variant->getStock();
        $known = (string) ($row['known'] ?? '');

        if ($stock === null || $current === null || $known === '') {
            return $stock;
        }

        return max(0, $current + $stock - (int) $known);
    }

    private function validate(array $data): array
    {
        if ($data['type'] !== ProductType::Physical->value) {
            return [];
        }

        if ($this->integer($data['weight'] ?? null) === null) {
            return ['weight' => 'admin.product_weight_required'];
        }

        $sizes = array_filter(['length', 'width', 'height'], static fn (string $name): bool => ($data[$name] ?? null) !== null);

        if ($sizes === [] || count($sizes) === 3) {
            return [];
        }

        return array_fill_keys(array_diff(['length', 'width', 'height'], $sizes), 'admin.product_dimensions');
    }

    private function applyTranslation(Product $product, string $locale, array $data): void
    {
        $product->getOrCreateTranslation($locale)
            ->setName((string) $data['name'])
            ->setDescription($this->text($data['description'] ?? null))
            ->setDetails($this->text($data['details'] ?? null));
    }

    private function applySettings(Product $product, array $data): void
    {
        $type = ProductType::from((string) $data['type']);
        $physical = $type === ProductType::Physical;
        $category = $this->integer($data['category'] ?? null);

        $product
            ->setType($type)
            ->setCategory($category === null ? null : $this->categories->find($category))
            ->setPrice($this->formatter->toMinor($data['price']))
            ->setWeight($physical ? $this->integer($data['weight']) : null)
            ->setLength($physical ? $this->millimeters($data['length'] ?? null) : null)
            ->setWidth($physical ? $this->millimeters($data['width'] ?? null) : null)
            ->setHeight($physical ? $this->millimeters($data['height'] ?? null) : null)
            ->setMaxPerOrder($this->integer($data['maxPerOrder'] ?? null))
            ->setFeatured((bool) $data['featured'])
            ->setEnabled((bool) $data['enabled']);
    }

    private function millimeters(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) round((float) $value * self::MILLIMETERS);
    }

    private function decimal(?int $value, int $divisor): ?float
    {
        return $value === null ? null : $value / $divisor;
    }

    private function integer(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
