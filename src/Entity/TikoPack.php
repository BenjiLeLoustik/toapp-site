<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\TikoPackRepository;
use App\Wallet\Shop\Enum\PackDiscount;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: TikoPackRepository::class)]
class TikoPack
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;
    use PositionTrait;

    #[ORM\Column]
    private int $tikos = 0;

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(length: 10, nullable: true)]
    private ?PackDiscount $discountType = null;

    #[ORM\Column]
    private int $discount = 0;

    #[ORM\Column]
    private bool $featured = false;

    public function getTikos(): int
    {
        return $this->tikos;
    }

    public function setTikos(int $tikos): static
    {
        $this->tikos = max(0, $tikos);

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

    public function getDiscountType(): ?PackDiscount
    {
        return $this->discountType;
    }

    public function getDiscount(): int
    {
        return $this->discount;
    }

    public function setDiscount(?PackDiscount $type, int $discount): static
    {
        $this->discountType = $type;
        $this->discount = $type === null ? 0 : max(0, $discount);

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
}
