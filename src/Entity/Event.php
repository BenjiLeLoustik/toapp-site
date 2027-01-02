<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Entity\Trait\SoftDeletableTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\BoostFormat;
use App\Event\Enum\EventAccess;
use App\Event\Enum\EventPayment;
use App\Event\Enum\EventStatus;
use App\Repository\EventRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventRepository::class)]
#[ORM\Index(columns: ['slug'], unique: true)]
#[ORM\Index(columns: ['status', 'startsAt'])]
#[ORM\Index(columns: ['latitude', 'longitude'])]
class Event
{
    use IdTrait;
    use TimestampableTrait;
    use SlugTrait;
    use SoftDeletableTrait;

    public const DEFAULT_CURRENCY = 'EUR';

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $organizer = null;

    #[ORM\ManyToOne(Establishment::class, onDelete: 'SET NULL')]
    private ?Establishment $establishment = null;

    #[ORM\ManyToOne(Category::class, nullable: false)]
    private ?Category $category = null;

    #[ORM\ManyToOne(EventSeries::class, onDelete: 'SET NULL')]
    private ?EventSeries $series = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $boostedUntil = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $highlightedUntil = null;

    #[ORM\Column(length: 150)]
    private string $title = '';

    #[ORM\Column(type: 'text')]
    private string $description = '';

    #[ORM\Column(nullable: true)]
    private ?string $coverPath = null;

    #[ORM\Column]
    private ?DateTimeImmutable $startsAt = null;

    #[ORM\Column]
    private ?DateTimeImmutable $endsAt = null;

    #[ORM\Column(length: 20)]
    private EventAccess $access = EventAccess::Public;

    #[ORM\Column(length: 20)]
    private EventStatus $status = EventStatus::Draft;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $publishedAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $capacity = null;

    #[ORM\Column(type: 'smallint')]
    private int $maxPerReservation = 5;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $minimumAge = null;

    #[ORM\Column(length: 3)]
    private string $currency = self::DEFAULT_CURRENCY;

    #[ORM\Column(length: 20)]
    private EventPayment $payment = EventPayment::OnSite;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $venueName = null;

    #[ORM\Column(length: 150)]
    private string $address = '';

    #[ORM\Column]
    private bool $addressVisible = true;

    #[ORM\Column(length: 12)]
    private string $postalCode = '';

    #[ORM\ManyToOne(City::class, nullable: false)]
    private ?City $city = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $region = null;

    #[ORM\Column(nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column]
    private bool $memoriesEnabled = false;

    #[ORM\OneToMany(EventTicket::class, mappedBy: 'event', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $tickets;

    #[ORM\OneToMany(EventOption::class, mappedBy: 'event', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $options;

    #[ORM\OneToMany(EventReservation::class, mappedBy: 'event', cascade: ['remove'])]
    private CollectionInterface $reservations;

    #[ORM\ManyToMany(ProviderCategory::class, joinTable: 'event_provider_need', joinColumn: 'event_id', inverseJoinColumn: 'category_id')]
    private CollectionInterface $needs;

    public function __construct()
    {
        $this->tickets = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->needs = new ArrayCollection();
    }

    public function getOrganizer(): ?User
    {
        return $this->organizer;
    }

    public function setOrganizer(User $organizer): static
    {
        $this->organizer = $organizer;

        return $this;
    }

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(?Establishment $establishment): static
    {
        $this->establishment = $establishment;

        return $this;
    }

    public function getHost(): ?Establishment
    {
        return $this->establishment?->isApproved() ? $this->establishment : null;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getSeries(): ?EventSeries
    {
        return $this->series;
    }

    public function setSeries(?EventSeries $series): static
    {
        $this->series = $series;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

        return $this;
    }

    public function getParagraphs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $this->description) ?: [])));
    }

    public function getCoverPath(): ?string
    {
        return $this->coverPath;
    }

    public function setCoverPath(?string $coverPath): static
    {
        $this->coverPath = $coverPath;

        return $this;
    }

    public function getStartsAt(): ?DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(DateTimeImmutable $startsAt): static
    {
        $this->startsAt = $startsAt;

        return $this;
    }

    public function getEndsAt(): ?DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(DateTimeImmutable $endsAt): static
    {
        $this->endsAt = $endsAt;

        return $this;
    }

    public function isPast(): bool
    {
        return $this->endsAt !== null && $this->endsAt < new DateTimeImmutable();
    }

    public function hasMemories(): bool
    {
        return $this->memoriesEnabled;
    }

    public function setMemoriesEnabled(bool $memoriesEnabled): static
    {
        $this->memoriesEnabled = $memoriesEnabled;

        return $this;
    }

    public function areMemoriesOpen(): bool
    {
        return $this->memoriesEnabled && $this->isPublished() && $this->isPast() && !$this->isDeleted();
    }

    public function getAccess(): EventAccess
    {
        return $this->access;
    }

    public function setAccess(EventAccess $access): static
    {
        $this->access = $access;

        return $this;
    }

    public function getStatus(): EventStatus
    {
        return $this->status;
    }

    public function setStatus(EventStatus $status): static
    {
        $this->status = $status;

        if ($status === EventStatus::Published) {
            $this->publishedAt ??= new DateTimeImmutable();
        }

        return $this;
    }

    public function isPublished(): bool
    {
        return $this->status === EventStatus::Published;
    }

    public function isCancelled(): bool
    {
        return $this->status === EventStatus::Cancelled;
    }

    public function getPublishedAt(): ?DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(?int $capacity): static
    {
        $this->capacity = $capacity === null ? null : max(1, $capacity);

        return $this;
    }

    public function isUnlimited(): bool
    {
        return $this->capacity === null;
    }

    public function getMaxPerReservation(): int
    {
        return $this->maxPerReservation;
    }

    public function setMaxPerReservation(int $maxPerReservation): static
    {
        $this->maxPerReservation = max(1, $maxPerReservation);

        return $this;
    }

    public function getMinimumAge(): ?int
    {
        return $this->minimumAge;
    }

    public function setMinimumAge(?int $minimumAge): static
    {
        $this->minimumAge = $minimumAge ?: null;

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = strtoupper($currency);

        return $this;
    }

    public function getPayment(): EventPayment
    {
        return $this->payment;
    }

    public function setPayment(EventPayment $payment): static
    {
        $this->payment = $payment;

        return $this;
    }

    public function hasPaidPrice(): bool
    {
        foreach ([...$this->tickets, ...$this->options] as $item) {
            if ($item->getPrice() > 0) {
                return true;
            }
        }

        return false;
    }

    public function getVenueName(): ?string
    {
        return $this->venueName;
    }

    public function setVenueName(?string $venueName): static
    {
        $this->venueName = self::nullable($venueName);

        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function isAddressVisible(): bool
    {
        return $this->addressVisible;
    }

    public function setAddressVisible(bool $addressVisible): static
    {
        $this->addressVisible = $addressVisible;

        return $this;
    }

    public function setAddress(string $address): static
    {
        $this->address = trim($address);

        return $this;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): static
    {
        $this->postalCode = trim($postalCode);

        return $this;
    }

    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(City $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getCityName(): string
    {
        return $this->city?->getName() ?? '';
    }

    public function getCountryCode(): string
    {
        return $this->city?->getCountryCode() ?? '';
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): static
    {
        $this->region = self::nullable($region);

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setCoordinates(?float $latitude, ?float $longitude): static
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;

        return $this;
    }

    public function getTickets(): CollectionInterface
    {
        return $this->tickets;
    }

    public function addTicket(EventTicket $ticket): static
    {
        if (!$this->tickets->contains($ticket)) {
            $this->tickets->add($ticket);
            $ticket->setEvent($this);
        }

        return $this;
    }

    public function removeTicket(EventTicket $ticket): static
    {
        $this->tickets->removeElement($ticket);

        return $this;
    }

    public function getMinPrice(): int
    {
        $prices = array_map(static fn (EventTicket $ticket): int => $ticket->getPrice(), iterator_to_array($this->tickets));

        return $prices === [] ? 0 : min($prices);
    }

    public function getOptions(): CollectionInterface
    {
        return $this->options;
    }

    public function addOption(EventOption $option): static
    {
        if (!$this->options->contains($option)) {
            $this->options->add($option);
            $option->setEvent($this);
        }

        return $this;
    }

    public function removeOption(EventOption $option): static
    {
        $this->options->removeElement($option);

        return $this;
    }

    public function getParticipantOptions(): array
    {
        return array_values(array_filter(iterator_to_array($this->options), static fn (EventOption $option): bool => $option->isPerParticipant()));
    }

    public function getSharedOptions(): array
    {
        return array_values(array_filter(iterator_to_array($this->options), static fn (EventOption $option): bool => !$option->isPerParticipant()));
    }

    public function getReservations(): CollectionInterface
    {
        return $this->reservations;
    }

    public function getNeeds(): CollectionInterface
    {
        return $this->needs;
    }

    public function getNeedList(): array
    {
        $needs = iterator_to_array($this->needs, false);
        usort($needs, static fn (ProviderCategory $a, ProviderCategory $b): int => [$a->getPosition(), $a->getId()] <=> [$b->getPosition(), $b->getId()]);

        return $needs;
    }

    public function setNeeds(array $needs): static
    {
        foreach (iterator_to_array($this->needs, false) as $need) {
            if (!in_array($need, $needs, true)) {
                $this->needs->removeElement($need);
            }
        }

        foreach ($needs as $need) {
            if (!$this->needs->contains($need)) {
                $this->needs->add($need);
            }
        }

        return $this;
    }

    public function getPostalAddress(): string
    {
        return trim(implode(', ', array_filter([
            $this->address,
            trim($this->postalCode . ' ' . $this->getCityName()),
        ])));
    }

    public function isListed(): bool
    {
        return $this->status === EventStatus::Published && $this->access === EventAccess::Public && !$this->isDeleted();
    }

    public function getBoostedUntil(): ?DateTimeImmutable
    {
        return $this->boostedUntil;
    }

    public function setBoostedUntil(?DateTimeImmutable $boostedUntil): static
    {
        $this->boostedUntil = $boostedUntil;

        return $this;
    }

    public function isBoosted(): bool
    {
        return $this->boostedUntil !== null && $this->boostedUntil > new DateTimeImmutable();
    }

    public function isSponsored(): bool
    {
        return $this->isBoosted()
            || ($this->organizer?->getEventFormat() === BoostFormat::Top && $this->isListed() && !$this->isPast());
    }

    public function getHighlightedUntil(): ?DateTimeImmutable
    {
        return $this->highlightedUntil;
    }

    public function setHighlightedUntil(?DateTimeImmutable $highlightedUntil): static
    {
        $this->highlightedUntil = $highlightedUntil;

        return $this;
    }

    public function isHighlighted(): bool
    {
        return $this->highlightedUntil !== null && $this->highlightedUntil > new DateTimeImmutable();
    }

    public function isOrganizedBy(?User $user): bool
    {
        return $user !== null && $this->organizer?->getId() === $user->getId();
    }

    public function isVisibleTo(?User $user): bool
    {
        return !$this->isDeleted()
            && ($this->status !== EventStatus::Draft || $this->isOrganizedBy($user));
    }

    protected function getSlugSource(): ?string
    {
        return $this->title;
    }

    private static function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}