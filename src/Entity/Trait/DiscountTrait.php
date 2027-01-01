<?php

declare(strict_types=1);

namespace App\Entity\Trait;

use App\Store\Discount\StoreDiscountType;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

trait DiscountTrait
{
    #[ORM\Column(length: 10, nullable: true)]
    private ?StoreDiscountType $discountType = null;

    #[ORM\Column(nullable: true)]
    private ?int $discountValue = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $discountStartsAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $discountEndsAt = null;

    public function getDiscountType(): ?StoreDiscountType
    {
        return $this->discountType;
    }

    public function getDiscountValue(): ?int
    {
        return $this->discountValue;
    }

    public function getDiscountStartsAt(): ?DateTimeImmutable
    {
        return $this->discountStartsAt;
    }

    public function getDiscountEndsAt(): ?DateTimeImmutable
    {
        return $this->discountEndsAt;
    }

    public function setDiscount(StoreDiscountType $type, int $value, ?DateTimeImmutable $startsAt, ?DateTimeImmutable $endsAt): static
    {
        $this->discountType = $type;
        $this->discountValue = max(1, $value);
        $this->discountStartsAt = $startsAt;
        $this->discountEndsAt = $endsAt;

        return $this;
    }

    public function removeDiscount(): static
    {
        $this->discountType = null;
        $this->discountValue = null;
        $this->discountStartsAt = null;
        $this->discountEndsAt = null;

        return $this;
    }

    public function reductionOn(int $price): int
    {
        $now = new DateTimeImmutable();

        if (
            $this->discountType === null
            || ($this->discountStartsAt !== null && $this->discountStartsAt > $now)
            || ($this->discountEndsAt !== null && $this->discountEndsAt < $now)
        ) {
            return 0;
        }

        return $this->discountType->reduction($price, (int) $this->discountValue);
    }
}
