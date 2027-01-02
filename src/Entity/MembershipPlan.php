<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\BoostFormat;
use App\Icon\Enum\Icon;
use App\Membership\Enum\PlanFeature;
use App\Repository\MembershipPlanRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: MembershipPlanRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class MembershipPlan implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;
    use TranslatableTrait;

    public const DEFAULT_ICON = Icon::Crown->value;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    #[ORM\Column]
    private bool $standard = false;

    #[ORM\Column]
    private bool $featured = false;

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $eventLimit = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $pageLimit = 0;

    #[ORM\Column(type: 'json')]
    private array $features = [];

    #[ORM\Column(length: 20, nullable: true)]
    private ?BoostFormat $eventFormat = null;

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = trim($icon) ?: self::DEFAULT_ICON;

        return $this;
    }

    public function isStandard(): bool
    {
        return $this->standard;
    }

    public function setStandard(bool $standard): static
    {
        $this->standard = $standard;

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

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = max(0, $price);

        return $this;
    }

    public function getEventLimit(): ?int
    {
        return $this->eventLimit;
    }

    public function setEventLimit(?int $eventLimit): static
    {
        $this->eventLimit = $eventLimit === null ? null : max(0, $eventLimit);

        return $this;
    }

    public function getFeatures(): array
    {
        return array_values(array_filter(array_map(PlanFeature::tryFrom(...), $this->features)));
    }

    public function setFeatures(array $features): static
    {
        $this->features = array_map(static fn (PlanFeature $feature): string => $feature->value, array_values($features));

        return $this;
    }

    public function allows(PlanFeature $feature): bool
    {
        return in_array($feature->value, $this->features, true);
    }

    public function getPageLimit(): ?int
    {
        return $this->pageLimit;
    }

    public function setPageLimit(?int $pageLimit): static
    {
        $this->pageLimit = $pageLimit === null ? null : max(0, $pageLimit);

        return $this;
    }

    public function getEventFormat(): ?BoostFormat
    {
        return $this->eventFormat;
    }

    public function setEventFormat(?BoostFormat $eventFormat): static
    {
        $this->eventFormat = $eventFormat;

        return $this;
    }
}
