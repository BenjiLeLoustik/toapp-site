<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\StoreOrderItemRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: StoreOrderItemRepository::class)]
class StoreOrderItem
{
    use IdTrait;

    #[ORM\ManyToOne(StoreOrder::class, inversedBy: 'items', nullable: false, onDelete: 'CASCADE')]
    private ?StoreOrder $order = null;

    #[ORM\ManyToOne(Product::class, nullable: true, onDelete: 'SET NULL')]
    private ?Product $product = null;

    #[ORM\ManyToOne(ProductVariant::class, nullable: true, onDelete: 'SET NULL')]
    private ?ProductVariant $variant = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 110, nullable: true)]
    private ?string $options = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $colorName = null;

    #[ORM\Column]
    private bool $physical = true;

    #[ORM\Column]
    private int $unitPrice = 0;

    #[ORM\Column(nullable: true)]
    private ?int $originalPrice = null;

    #[ORM\Column]
    private int $weight = 0;

    #[ORM\Column(type: 'smallint')]
    private int $quantity = 1;

    public function __construct(ProductVariant $variant, int $quantity)
    {
        $product = $variant->getProduct();
        $this->product = $product;
        $this->variant = $variant;
        $this->name = $product->getName();
        $this->options = $variant->getLabel() ?: null;
        $this->sku = $variant->getSku();
        $this->colorName = $variant->getColorName();
        $this->physical = $product->isPhysical();
        $this->unitPrice = $variant->getFinalPrice();
        $this->originalPrice = $variant->isDiscounted() ? $variant->getBasePrice() : null;
        $this->weight = $variant->getFinalWeight();
        $this->quantity = max(1, $quantity);
    }

    public function getOrder(): ?StoreOrder
    {
        return $this->order;
    }

    public function setOrder(?StoreOrder $order): static
    {
        $this->order = $order;

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function getVariant(): ?ProductVariant
    {
        return $this->variant;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getOptions(): ?string
    {
        return $this->options;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function getColorName(): ?string
    {
        return $this->colorName;
    }

    public function isPhysical(): bool
    {
        return $this->physical;
    }

    public function getUnitPrice(): int
    {
        return $this->unitPrice;
    }

    public function getOriginalPrice(): ?int
    {
        return $this->originalPrice;
    }

    public function getWeight(): int
    {
        return $this->weight;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }

    public function getCoverPath(): ?string
    {
        return $this->product?->getCoverPath($this->colorName);
    }
}
