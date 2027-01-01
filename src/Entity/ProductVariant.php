<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\DiscountTrait;
use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Repository\ProductVariantRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ProductVariantRepository::class)]
class ProductVariant
{
    use IdTrait;
    use PositionTrait;
    use EnabledTrait;
    use DiscountTrait;

    #[ORM\ManyToOne(Product::class, inversedBy: 'variants', nullable: false, onDelete: 'CASCADE')]
    private ?Product $product = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $size = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $colorName = null;

    #[ORM\Column(length: 7, nullable: true)]
    private ?string $colorHex = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(nullable: true)]
    private ?int $price = null;

    #[ORM\Column(nullable: true)]
    private ?int $weight = null;

    #[ORM\Column(nullable: true)]
    private ?int $stock = null;

    #[ORM\Column]
    private bool $ownDiscount = false;

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): static
    {
        $this->product = $product;

        return $this;
    }

    public function getSize(): ?string
    {
        return $this->size;
    }

    public function setSize(?string $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function getColorName(): ?string
    {
        return $this->colorName;
    }

    public function setColorName(?string $colorName): static
    {
        $this->colorName = $colorName;

        return $this;
    }

    public function getColorHex(): ?string
    {
        return $this->colorHex;
    }

    public function setColorHex(?string $colorHex): static
    {
        $this->colorHex = $colorHex;

        return $this;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(?string $sku): static
    {
        $this->sku = $sku;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(?int $price): static
    {
        $this->price = $price;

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

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(?int $stock): static
    {
        $this->stock = $stock;

        return $this;
    }

    public function hasOwnDiscount(): bool
    {
        return $this->ownDiscount;
    }

    public function setOwnDiscount(bool $ownDiscount): static
    {
        $this->ownDiscount = $ownDiscount;

        return $this;
    }

    public function getBasePrice(): int
    {
        return $this->price ?? $this->product->getPrice();
    }

    public function getFinalPrice(): int
    {
        $price = $this->getBasePrice();

        return $price - ($this->ownDiscount ? $this->reductionOn($price) : $this->product->reductionOn($price));
    }

    public function isDiscounted(): bool
    {
        return $this->getFinalPrice() < $this->getBasePrice();
    }

    public function getDiscountRate(): int
    {
        return $this->isDiscounted() ? max(1, (int) floor(100 - $this->getFinalPrice() * 100 / $this->getBasePrice())) : 0;
    }

    public function getFinalWeight(): int
    {
        return $this->product->isPhysical() ? ($this->weight ?? $this->product->getWeight() ?? 0) : 0;
    }

    public function getLabel(): string
    {
        return implode(' · ', array_filter([$this->colorName, $this->size], static fn (?string $part): bool => $part !== null && $part !== ''));
    }

    public function isInStock(int $quantity = 1): bool
    {
        return $this->stock === null || $this->stock >= $quantity;
    }
}
