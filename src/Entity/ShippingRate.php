<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\ShippingRateRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ShippingRateRepository::class)]
class ShippingRate
{
    use IdTrait;

    #[ORM\ManyToOne(ShippingZone::class, inversedBy: 'rates', nullable: false, onDelete: 'CASCADE')]
    private ?ShippingZone $zone = null;

    #[ORM\Column]
    private int $maxWeight = 0;

    #[ORM\Column]
    private int $price = 0;

    public function getZone(): ?ShippingZone
    {
        return $this->zone;
    }

    public function setZone(?ShippingZone $zone): static
    {
        $this->zone = $zone;

        return $this;
    }

    public function getMaxWeight(): int
    {
        return $this->maxWeight;
    }

    public function setMaxWeight(int $maxWeight): static
    {
        $this->maxWeight = max(1, $maxWeight);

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
}
