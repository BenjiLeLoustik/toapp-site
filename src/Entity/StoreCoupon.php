<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\StoreCouponRepository;
use App\Store\Coupon\Enum\StoreCouponType;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: StoreCouponRepository::class)]
#[ORM\Index(columns: ['code'], unique: true)]
class StoreCoupon
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;

    public const CODE_LENGTH = 30;

    #[ORM\Column(length: self::CODE_LENGTH)]
    private string $code = '';

    #[ORM\Column(length: 10)]
    private StoreCouponType $type = StoreCouponType::Percent;

    #[ORM\Column(nullable: true)]
    private ?int $discountValue = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $targets = null;

    #[ORM\Column(nullable: true)]
    private ?int $minimumAmount = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $startsAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $expiresAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $maxUses = null;

    #[ORM\Column(nullable: true)]
    private ?int $maxPerUser = null;

    #[ORM\Column]
    private bool $combinable = true;

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    public static function productTarget(Product $product): string
    {
        return 'p' . $product->getId();
    }

    public static function variantTarget(ProductVariant $variant): string
    {
        return 'v' . $variant->getId();
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = self::normalize($code);

        return $this;
    }

    public function getType(): StoreCouponType
    {
        return $this->type;
    }

    public function getDiscountValue(): ?int
    {
        return $this->discountValue;
    }

    public function setDiscount(StoreCouponType $type, ?int $value): static
    {
        $this->type = $type;
        $this->discountValue = $type->discount() === null ? null : max(1, (int) $value);

        return $this;
    }

    public function getTargets(): ?array
    {
        return $this->targets;
    }

    public function setTargets(?array $targets): static
    {
        $this->targets = $targets === null ? null : array_values($targets);

        return $this;
    }

    public function getMinimumAmount(): ?int
    {
        return $this->minimumAmount;
    }

    public function setMinimumAmount(?int $minimumAmount): static
    {
        $this->minimumAmount = $minimumAmount;

        return $this;
    }

    public function getStartsAt(): ?DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getExpiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setPeriod(?DateTimeImmutable $startsAt, ?DateTimeImmutable $expiresAt): static
    {
        $this->startsAt = $startsAt;
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getMaxUses(): ?int
    {
        return $this->maxUses;
    }

    public function getMaxPerUser(): ?int
    {
        return $this->maxPerUser;
    }

    public function setLimits(?int $maxUses, ?int $maxPerUser): static
    {
        $this->maxUses = $maxUses;
        $this->maxPerUser = $maxPerUser;

        return $this;
    }

    public function isCombinable(): bool
    {
        return $this->combinable;
    }

    public function setCombinable(bool $combinable): static
    {
        $this->combinable = $combinable;

        return $this;
    }

    public function covers(ProductVariant $variant): bool
    {
        return $this->targets === null
            || in_array(self::variantTarget($variant), $this->targets, true)
            || in_array(self::productTarget($variant->getProduct()), $this->targets, true);
    }
}
