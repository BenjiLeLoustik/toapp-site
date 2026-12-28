<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Promo\Enum\PromoCodeType;
use App\Repository\EventPromoCodeRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventPromoCodeRepository::class)]
#[ORM\Index(columns: ['event', 'code'], unique: true)]
class EventPromoCode
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;

    public const CODE_LENGTH = 20;

    public const RATE_MAX = 100;

    #[ORM\ManyToOne(Event::class, nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\Column(length: self::CODE_LENGTH)]
    private string $code = '';

    #[ORM\Column(length: 10)]
    private PromoCodeType $type = PromoCodeType::Percent;

    #[ORM\Column]
    private int $value = 0;

    #[ORM\Column(length: 3)]
    private string $currency = Event::DEFAULT_CURRENCY;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $expiresAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $maxUses = null;

    #[ORM\Column]
    private bool $allDates = false;

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(Event $event): static
    {
        $this->event = $event;

        return $this;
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

    public function getType(): PromoCodeType
    {
        return $this->type;
    }

    public function isPercent(): bool
    {
        return $this->type === PromoCodeType::Percent;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setDiscount(PromoCodeType $type, int $value, string $currency): static
    {
        $this->type = $type;
        $this->value = $type === PromoCodeType::Percent ? min(self::RATE_MAX, max(1, $value)) : max(1, $value);
        $this->currency = strtoupper($currency);

        return $this;
    }

    public function getExpiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt < new DateTimeImmutable();
    }

    public function getMaxUses(): ?int
    {
        return $this->maxUses;
    }

    public function setMaxUses(?int $maxUses): static
    {
        $this->maxUses = $maxUses === null ? null : max(1, $maxUses);

        return $this;
    }

    public function isForAllDates(): bool
    {
        return $this->allDates;
    }

    public function setAllDates(bool $allDates): static
    {
        $this->allDates = $allDates;

        return $this;
    }
}
