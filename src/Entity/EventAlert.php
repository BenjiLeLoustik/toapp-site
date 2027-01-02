<?php

declare(strict_types=1);

namespace App\Entity;

use App\Alert\Enum\AlertDays;
use App\Alert\Enum\AlertFrequency;
use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Search\EventPrice;
use App\Repository\EventAlertRepository;
use App\Website\Period\Enum\Period;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventAlertRepository::class)]
#[ORM\Index(columns: ['enabled', 'frequency', 'checkedAt'])]
class EventAlert
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 80)]
    private string $name = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $keywords = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $categories = null;

    #[ORM\ManyToOne(Locality::class, onDelete: 'CASCADE')]
    private ?Locality $locality = null;

    #[ORM\Column]
    private int $radius = 25;

    #[ORM\Column(length: 10)]
    private AlertDays $days = AlertDays::Any;

    #[ORM\Column(length: 10, nullable: true)]
    private ?Period $moment = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $startsOn = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $endsOn = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?EventPrice $price = null;

    #[ORM\Column(length: 10)]
    private AlertFrequency $frequency = AlertFrequency::Instant;

    #[ORM\Column]
    private ?DateTimeImmutable $checkedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $sentAt = null;

    #[ORM\Column]
    private int $sentCount = 0;

    public function isOwnedBy(User $user): bool
    {
        return $this->user?->getId() === $user->getId();
    }

    public function isExpired(): bool
    {
        return $this->endsOn !== null && $this->endsOn < new DateTimeImmutable('today');
    }

    public function registerSending(int $events, DateTimeImmutable $date): static
    {
        $this->sentAt = $date;
        $this->sentCount += $events;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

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

    public function getKeywords(): ?string
    {
        return $this->keywords;
    }

    public function setKeywords(?string $keywords): static
    {
        $this->keywords = $keywords;

        return $this;
    }

    public function getCategories(): ?array
    {
        return $this->categories;
    }

    public function setCategories(?array $categories): static
    {
        $this->categories = $categories;

        return $this;
    }

    public function getLocality(): ?Locality
    {
        return $this->locality;
    }

    public function setLocality(?Locality $locality): static
    {
        $this->locality = $locality;

        return $this;
    }

    public function getRadius(): int
    {
        return $this->radius;
    }

    public function setRadius(int $radius): static
    {
        $this->radius = $radius;

        return $this;
    }

    public function getDays(): AlertDays
    {
        return $this->days;
    }

    public function setDays(AlertDays $days): static
    {
        $this->days = $days;

        return $this;
    }

    public function getMoment(): ?Period
    {
        return $this->moment;
    }

    public function setMoment(?Period $moment): static
    {
        $this->moment = $moment;

        return $this;
    }

    public function getStartsOn(): ?DateTimeImmutable
    {
        return $this->startsOn;
    }

    public function setStartsOn(?DateTimeImmutable $startsOn): static
    {
        $this->startsOn = $startsOn;

        return $this;
    }

    public function getEndsOn(): ?DateTimeImmutable
    {
        return $this->endsOn;
    }

    public function setEndsOn(?DateTimeImmutable $endsOn): static
    {
        $this->endsOn = $endsOn;

        return $this;
    }

    public function getPrice(): ?EventPrice
    {
        return $this->price;
    }

    public function setPrice(?EventPrice $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getFrequency(): AlertFrequency
    {
        return $this->frequency;
    }

    public function setFrequency(AlertFrequency $frequency): static
    {
        $this->frequency = $frequency;

        return $this;
    }

    public function getCheckedAt(): ?DateTimeImmutable
    {
        return $this->checkedAt;
    }

    public function setCheckedAt(DateTimeImmutable $checkedAt): static
    {
        $this->checkedAt = $checkedAt;

        return $this;
    }

    public function getSentAt(): ?DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function setSentAt(?DateTimeImmutable $sentAt): static
    {
        $this->sentAt = $sentAt;

        return $this;
    }

    public function getSentCount(): int
    {
        return $this->sentCount;
    }

    public function setSentCount(int $sentCount): static
    {
        $this->sentCount = $sentCount;

        return $this;
    }
}
