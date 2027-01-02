<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\Product;
use App\Entity\ProductVariant;
use App\Form\Admin\Store\ProductSpecForm;
use App\Helper\WeightHelper;
use App\Repository\ProductCategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\ProductVariantRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ContentLocales;
use App\Store\Discount\DiscountEditor;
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
        private DiscountEditor $discounts,
        private ColorNamer $colors,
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
            ...$this->discounts->data($product),
            'weight' => WeightHelper::toKilograms($product->getWeight()),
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
            'specs' => $translation?->getSpecs() ?? [],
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
                'colorHex' => ColorNamer::normalize($variant->getColorHex()),
                'sku' => $variant->getSku(),
                'price' => $this->decimal($variant->getPrice(), 100),
                'weight' => WeightHelper::toKilograms($variant->getWeight()),
                'stock' => $variant->getStock(),
                'enabled' => $variant->isEnabled(),
                ...$this->discounts->data($variant),
            ];
        }

        return ['variants' => $rows];
    }

    public function updateVariants(Product $product, array $data): array
    {
        $rows = (array) ($data['variants'] ?? []);
        $labels = array_map(fn (array $row): string => mb_strtolower(ColorNamer::normalize($row['colorHex'] ?? null) . '|' . $this->text($row['size'] ?? null)), $rows);
        $errors = [];

        foreach ($rows as $key => $row) {
            foreach ($this->discounts->errors($row) as $field => $message) {
                $errors[sprintf('variants.%s.%s', $key, $field)] = $message;
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        if (count(array_unique($labels)) !== count($labels)) {
            return ['variants' => 'admin.variant_duplicate'];
        }

        $this->entityManager->transactional(function () use ($product, $rows): void {
            $existing = [];

            foreach ($product->getVariants() as $variant) {
                $existing[$variant->getId()] = $variant;
            }

            $this->variants->lock(array_keys($existing));

            $names = $this->colorNames($existing, $rows);
            $renamed = [];

            foreach (array_values($rows) as $position => $row) {
                $id = (int) ($row['id'] ?? 0);
                $variant = $existing[$id] ?? new ProductVariant();
                $hex = ColorNamer::normalize($row['colorHex'] ?? null);
                $color = $hex === null ? null : $names[$hex];

                if ($variant->getColorName() !== null) {
                    $renamed[$variant->getColorName()] ??= $color;
                }

                $variant
                    ->setSize($this->text($row['size'] ?? null))
                    ->setColorName($color)
                    ->setColorHex($hex)
                    ->setSku($this->text($row['sku'] ?? null))
                    ->setPrice(($row['price'] ?? null) === null ? null : $this->formatter->toMinor($row['price']))
                    ->setWeight($product->isPhysical() ? WeightHelper::toGrams($row['weight'] ?? null) : null)
                    ->setStock($this->stock($variant, $row))
                    ->setEnabled((bool) $row['enabled'])
                    ->setPosition($position);
                $this->discounts->apply($variant, $row);

                if (isset($existing[$id])) {
                    unset($existing[$id]);
                } else {
                    $product->addVariant($variant);
                }
            }

            foreach ($existing as $variant) {
                $product->removeVariant($variant);
            }

            foreach ($product->getPhotos() as $photo) {
                if ($photo->getColorName() !== null && !in_array($photo->getColorName(), $names, true)) {
                    $photo->setColorName($renamed[$photo->getColorName()] ?? null);
                }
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

    private function colorNames(array $variants, array $rows): array
    {
        $colors = array_filter(array_map(static fn (array $row): ?string => ColorNamer::normalize($row['colorHex'] ?? null), $rows));
        $names = [];

        foreach ($variants as $variant) {
            $hex = ColorNamer::normalize($variant->getColorHex());
            $name = $variant->getColorName();

            if ($name !== null && in_array($hex, $colors, true) && !isset($names[$hex]) && !in_array($name, $names, true)) {
                $names[$hex] = $name;
            }
        }

        foreach ($colors as $hex) {
            $names[$hex] ??= $this->colors->name($hex, $names);
        }

        return $names;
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
        return [...$this->parcelErrors($data), ...$this->discounts->errors($data)];
    }

    private function parcelErrors(array $data): array
    {
        if ($data['type'] !== ProductType::Physical->value) {
            return [];
        }

        if (($data['weight'] ?? null) === null || $data['weight'] === '') {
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
            ->setDetails($this->text($data['details'] ?? null))
            ->setSpecs($this->specs((array) ($data['specs'] ?? [])));
    }

    private function specs(array $rows): array
    {
        return array_map(fn (array $row): array => [
            'icon' => $this->text($row['icon'] ?? null) ?? ProductSpecForm::DEFAULT_ICON,
            'label' => (string) $this->text($row['label'] ?? null),
            'value' => (string) $this->text($row['value'] ?? null),
        ], array_values($rows));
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
            ->setWeight($physical ? WeightHelper::toGrams($data['weight']) : null)
            ->setLength($physical ? $this->millimeters($data['length'] ?? null) : null)
            ->setWidth($physical ? $this->millimeters($data['width'] ?? null) : null)
            ->setHeight($physical ? $this->millimeters($data['height'] ?? null) : null)
            ->setMaxPerOrder($this->integer($data['maxPerOrder'] ?? null))
            ->setFeatured((bool) $data['featured'])
            ->setEnabled((bool) $data['enabled']);
        $this->discounts->apply($product, $data);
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
