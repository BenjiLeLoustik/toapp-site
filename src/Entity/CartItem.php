<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\CartItemRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: CartItemRepository::class)]
#[ORM\Index(columns: ['user', 'variant'], unique: true)]
class CartItem
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(ProductVariant::class, nullable: false, onDelete: 'CASCADE')]
    private ?ProductVariant $variant = null;

    #[ORM\Column(type: 'smallint')]
    private int $quantity = 1;

    public function __construct(User $user, ProductVariant $variant)
    {
        $this->user = $user;
        $this->variant = $variant;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getVariant(): ?ProductVariant
    {
        return $this->variant;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = max(1, $quantity);

        return $this;
    }
}
