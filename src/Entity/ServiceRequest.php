<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Provider\Request\Enum\ServiceRequestParty;
use App\Provider\Request\Enum\ServiceRequestStatus;
use App\Repository\ServiceRequestRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ServiceRequestRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
#[ORM\Index(columns: ['status', 'startsAt'])]
class ServiceRequest
{
    use IdTrait;
    use TimestampableTrait;

    public const REFERENCE_LENGTH = 8;

    public const STATE_EXPIRED = 'expired';

    private const DISCUSSION_PERIOD = '-30 days';

    #[ORM\Column(length: self::REFERENCE_LENGTH)]
    private string $reference = '';

    #[ORM\ManyToOne(Event::class, onDelete: 'SET NULL')]
    private ?Event $event = null;

    #[ORM\Column(length: 150)]
    private string $eventTitle = '';

    #[ORM\ManyToOne(Provider::class, onDelete: 'SET NULL')]
    private ?Provider $provider = null;

    #[ORM\Column(length: 150)]
    private string $providerName = '';

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $organizer = null;

    #[ORM\ManyToOne(ProviderCategory::class, onDelete: 'SET NULL')]
    private ?ProviderCategory $category = null;

    #[ORM\Column(length: 20)]
    private ServiceRequestStatus $status = ServiceRequestStatus::Pending;

    #[ORM\Column]
    private ?DateTimeImmutable $startsAt = null;

    #[ORM\Column]
    private ?DateTimeImmutable $endsAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $decidedAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $price = null;

    #[ORM\Column(length: 3)]
    private string $currency = Provider::DEFAULT_CURRENCY;

    #[ORM\Column(length: 20, nullable: true)]
    private ?ServiceRequestParty $offeredBy = null;

    #[ORM\Column]
    private int $organizerSeen = 0;

    #[ORM\Column]
    private int $providerSeen = 0;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $reviewRequestedAt = null;

    #[ORM\OneToMany(ServiceRequestEntry::class, mappedBy: 'request', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['id' => 'ASC'])]
    private CollectionInterface $entries;

    public function __construct()
    {
        $this->entries = new ArrayCollection();
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = strtoupper($reference);

        return $this;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(Event $event): static
    {
        $this->event = $event;

        return $this->followEvent();
    }

    public function followEvent(): static
    {
        if ($this->event !== null) {
            $this->eventTitle = $this->event->getTitle();
            $this->startsAt = $this->event->getStartsAt();
            $this->endsAt = $this->event->getEndsAt();
        }

        return $this;
    }

    public function getEventTitle(): string
    {
        return $this->event?->getTitle() ?? $this->eventTitle;
    }

    public function getProvider(): ?Provider
    {
        return $this->provider;
    }

    public function setProvider(Provider $provider): static
    {
        $this->provider = $provider;
        $this->providerName = $provider->getName();
        $this->currency = $provider->getCurrency();

        return $this;
    }

    public function getProviderName(): string
    {
        return $this->provider?->getName() ?? $this->providerName;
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

    public function getCategory(): ?ProviderCategory
    {
        return $this->category;
    }

    public function setCategory(ProviderCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getCategoryName(): string
    {
        return $this->category?->getName() ?? '';
    }

    public function getStatus(): ServiceRequestStatus
    {
        return $this->status;
    }

    public function setStatus(ServiceRequestStatus $status): static
    {
        $this->status = $status;
        $this->decidedAt = $status === ServiceRequestStatus::Pending ? null : new DateTimeImmutable();

        return $this;
    }

    public function getStartsAt(): ?DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): ?DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function getDecidedAt(): ?DateTimeImmutable
    {
        return $this->decidedAt;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getOfferedBy(): ?ServiceRequestParty
    {
        return $this->offeredBy;
    }

    public function setOffer(int $price, ServiceRequestParty $party): static
    {
        $this->price = $price;
        $this->offeredBy = $party;

        return $this;
    }

    public function restateOffer(): static
    {
        $this->offeredBy = $this->price === null ? null : ServiceRequestParty::Organizer;

        return $this;
    }

    public function getDecider(): ServiceRequestParty
    {
        return $this->offeredBy?->other() ?? ServiceRequestParty::Provider;
    }

    public function getSeen(ServiceRequestParty $party): int
    {
        return $party === ServiceRequestParty::Provider ? $this->providerSeen : $this->organizerSeen;
    }

    public function setSeen(ServiceRequestParty $party, int $entry): static
    {
        if ($party === ServiceRequestParty::Provider) {
            $this->providerSeen = $entry;
        } else {
            $this->organizerSeen = $entry;
        }

        return $this;
    }

    public function getReviewRequestedAt(): ?DateTimeImmutable
    {
        return $this->reviewRequestedAt;
    }

    public function markReviewRequested(): static
    {
        $this->reviewRequestedAt = new DateTimeImmutable();

        return $this;
    }

    public function partyOf(?User $user): ?ServiceRequestParty
    {
        return match (true) {
            $this->isProvidedBy($user) => ServiceRequestParty::Provider,
            $this->isOrganizedBy($user) => ServiceRequestParty::Organizer,
            default => null,
        };
    }

    public function isDiscussable(): bool
    {
        return $this->provider !== null
            && $this->organizer !== null
            && ($this->isPending() || ($this->isAccepted() && $this->endsAt > new DateTimeImmutable(self::DISCUSSION_PERIOD)));
    }

    public function isReviewable(): bool
    {
        return $this->provider !== null && $this->organizer !== null && $this->isAccepted() && $this->isPast();
    }

    public function getEntries(): CollectionInterface
    {
        return $this->entries;
    }

    public function addEntry(ServiceRequestEntry $entry): static
    {
        if (!$this->entries->contains($entry)) {
            $this->entries->add($entry);
            $entry->setRequest($this);
        }

        return $this;
    }

    public function isPending(): bool
    {
        return $this->status === ServiceRequestStatus::Pending && !$this->isExpired();
    }

    public function isAccepted(): bool
    {
        return $this->status === ServiceRequestStatus::Accepted;
    }

    public function isExpired(): bool
    {
        return $this->status === ServiceRequestStatus::Pending && $this->startsAt <= new DateTimeImmutable();
    }

    public function isPast(): bool
    {
        return $this->endsAt <= new DateTimeImmutable();
    }

    public function isActive(): bool
    {
        return $this->isPending() || ($this->isAccepted() && $this->startsAt > new DateTimeImmutable());
    }

    public function getState(): string
    {
        return $this->isExpired() ? self::STATE_EXPIRED : $this->status->value;
    }

    public function isOrganizedBy(?User $user): bool
    {
        return $user !== null && $this->organizer?->getId() === $user->getId();
    }

    public function isProvidedBy(?User $user): bool
    {
        return $this->provider !== null && $this->provider->isOwnedBy($user);
    }
}
