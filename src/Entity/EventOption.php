<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Icon\Enum\Icon;
use App\Repository\EventOptionRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventOptionRepository::class)]
class EventOption
{
    use IdTrait;
    use PositionTrait;

    public const DEFAULT_ICON = Icon::Sparkles->value;

    #[ORM\ManyToOne(Event::class, inversedBy: 'options', nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\Column(length: 80)]
    private string $name = '';

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column]
    private bool $perParticipant = false;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $maxQuantity = null;

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $description = trim((string) $description);
        $this->description = $description === '' ? null : $description;

        return $this;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = trim($icon) ?: self::DEFAULT_ICON;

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

    public function isPerParticipant(): bool
    {
        return $this->perParticipant;
    }

    public function setPerParticipant(bool $perParticipant): static
    {
        $this->perParticipant = $perParticipant;

        if ($perParticipant) {
            $this->maxQuantity = null;
        }

        return $this;
    }

    public function getMaxQuantity(): ?int
    {
        return $this->maxQuantity;
    }

    public function setMaxQuantity(?int $maxQuantity): static
    {
        $this->maxQuantity = $this->perParticipant || $maxQuantity === null ? null : max(1, $maxQuantity);

        return $this;
    }
}