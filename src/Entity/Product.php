<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\DiscountTrait;
use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ProductRepository;
use App\Store\Enum\ProductType;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: ProductRepository::class)]
#[ORM\Index(columns: ['slug'], unique: true)]
#[ORM\Index(columns: ['enabled'])]
class Product implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;
    use DiscountTrait;
    use SlugTrait;
    use TranslatableTrait;

    #[ORM\Column(length: 20)]
    private ProductType $type = ProductType::Physical;

    #[ORM\ManyToOne(ProductCategory::class, nullable: true, onDelete: 'SET NULL')]
    private ?ProductCategory $category = null;

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(nullable: true)]
    private ?int $weight = null;

    #[ORM\Column(nullable: true)]
    private ?int $length = null;

    #[ORM\Column(nullable: true)]
    private ?int $width = null;

    #[ORM\Column(nullable: true)]
    private ?int $height = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $maxPerOrder = null;

    #[ORM\Column]
    private bool $featured = false;

    #[ORM\OneToMany(ProductVariant::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC', 'id' => 'ASC'])]
    private CollectionInterface $variants;

    #[ORM\OneToMany(ProductPhoto::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC', 'id' => 'ASC'])]
    private CollectionInterface $photos;

    public function __construct()
    {
        $this->variants = new ArrayCollection();
        $this->photos = new ArrayCollection();
    }

    public function getType(): ProductType
    {
        return $this->type;
    }

    public function setType(ProductType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getCategory(): ?ProductCategory
    {
        return $this->category;
    }

    public function setCategory(?ProductCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = max(0, $price);

        return $this;
    }

    public function getWeight(): ?int
    {
        return $this->weight;
    }

    public function setWeight(?int $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function getLength(): ?int
    {
        return $this->length;
    }

    public function setLength(?int $length): static
    {
        $this->length = $length;

        return $this;
    }

    public function getWidth(): ?int
    {
        return $this->width;
    }

    public function setWidth(?int $width): static
    {
        $this->width = $width;

        return $this;
    }

    public function getHeight(): ?int
    {
        return $this->height;
    }

    public function setHeight(?int $height): static
    {
        $this->height = $height;

        return $this;
    }

    public function getMaxPerOrder(): ?int
    {
        return $this->maxPerOrder;
    }

    public function setMaxPerOrder(?int $maxPerOrder): static
    {
        $this->maxPerOrder = $maxPerOrder;

        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): static
    {
        $this->featured = $featured;

        return $this;
    }

    public function getVariants(): CollectionInterface
    {
        return $this->variants;
    }

    public function getPhotos(): CollectionInterface
    {
        return $this->photos;
    }

    public function addVariant(ProductVariant $variant): static
    {
        if (!$this->variants->contains($variant)) {
            $this->variants->add($variant);
        }

        $variant->setProduct($this);

        return $this;
    }

    public function removeVariant(ProductVariant $variant): static
    {
        $this->variants->removeElement($variant);

        return $this;
    }

    public function addPhoto(ProductPhoto $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
        }

        $photo->setProduct($this);

        return $this;
    }

    public function removePhoto(ProductPhoto $photo): static
    {
        $this->photos->removeElement($photo);

        return $this;
    }

    public function getName(): string
    {
        return $this->translate()?->getName() ?? '';
    }

    public function isPhysical(): bool
    {
        return $this->type === ProductType::Physical;
    }

    public function hasDimensions(): bool
    {
        return $this->length !== null && $this->width !== null && $this->height !== null;
    }

    public function getEnabledVariants(): array
    {
        return array_values(array_filter(
            iterator_to_array($this->variants, false),
            static fn (ProductVariant $variant): bool => $variant->isEnabled(),
        ));
    }

    public function getMinimumPrice(): int
    {
        return $this->getCheapestVariant()?->getFinalPrice() ?? $this->price;
    }

    public function getCheapestVariant(): ?ProductVariant
    {
        $variants = $this->getEnabledVariants();
        usort($variants, static fn (ProductVariant $a, ProductVariant $b): int => $a->getFinalPrice() <=> $b->getFinalPrice());

        return $variants[0] ?? null;
    }

    public function getDiscountRate(): int
    {
        return max([0, ...array_map(static fn (ProductVariant $variant): int => $variant->getDiscountRate(), $this->getEnabledVariants())]);
    }

    public function getMaximumPrice(): int
    {
        $prices = array_map(static fn (ProductVariant $variant): int => $variant->getFinalPrice(), $this->getEnabledVariants());

        return $prices === [] ? $this->price : max($prices);
    }

    public function isInStock(): bool
    {
        foreach ($this->getEnabledVariants() as $variant) {
            if ($variant->isInStock()) {
                return true;
            }
        }

        return false;
    }

    public function getStock(): ?int
    {
        $total = 0;

        foreach ($this->getEnabledVariants() as $variant) {
            if ($variant->getStock() === null) {
                return null;
            }

            $total += max(0, $variant->getStock());
        }

        return $total;
    }

    public function getColors(): array
    {
        $colors = [];

        foreach ($this->variants as $variant) {
            if ($variant->getColorName() !== null) {
                $colors[$variant->getColorName()] ??= $variant->getColorHex();
            }
        }

        return $colors;
    }

    public function getCoverPath(?string $color = null): ?string
    {
        $cover = null;

        foreach ($this->photos as $photo) {
            if ($color !== null && $photo->getColorName() === $color) {
                return $photo->getPath();
            }

            $cover ??= $photo->getPath();
        }

        return $cover;
    }

    protected function getSlugSource(): ?string
    {
        return $this->getName();
    }
}
