<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\EventPayment;
use App\Event\Enum\EventReservationStatus;
use App\Repository\EventReservationRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventReservationRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
#[ORM\Index(columns: ['status'])]
class EventReservation
{
    use IdTrait;
    use TimestampableTrait;

    public const REFERENCE_LENGTH = 8;

    #[ORM\ManyToOne(Event::class, inversedBy: 'reservations', nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 8)]
    private string $reference = '';

    #[ORM\Column(length: 20)]
    private EventReservationStatus $status = EventReservationStatus::Pending;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column]
    private int $total = 0;

    #[ORM\Column(length: 3)]
    private string $currency = Event::DEFAULT_CURRENCY;

    #[ORM\Column(length: 20)]
    private EventPayment $payment = EventPayment::OnSite;

    #[ORM\Column]
    private int $tikoTotal = 0;

    #[ORM\ManyToOne(EventPromoCode::class, onDelete: 'SET NULL')]
    private ?EventPromoCode $promoCode = null;

    #[ORM\Column(length: EventPromoCode::CODE_LENGTH, nullable: true)]
    private ?string $promoLabel = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $discountRate = null;

    #[ORM\Column]
    private int $discountAmount = 0;

    #[ORM\Column]
    private int $discount = 0;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $refundedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $paidOutAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $confirmedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $remindedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $reviewRequestedAt = null;

    #[ORM\OneToMany(EventReservationParticipant::class, mappedBy: 'reservation', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['id' => 'ASC'])]
    private CollectionInterface $participants;

    #[ORM\OneToMany(EventReservationOption::class, mappedBy: 'reservation', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['id' => 'ASC'])]
    private CollectionInterface $options;

    public function __construct()
    {
        $this->participants = new ArrayCollection();
        $this->options = new ArrayCollection();
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(Event $event): static
    {
        $this->event = $event;
        $this->currency = $event->getCurrency();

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

    public function getRemindedAt(): ?DateTimeImmutable
    {
        return $this->remindedAt;
    }

    public function markReminded(): static
    {
        $this->remindedAt = new DateTimeImmutable();

        return $this;
    }

    public function resetReminder(): static
    {
        $this->remindedAt = null;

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

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = strtoupper($reference);

        return $this;
    }

    public function getStatus(): EventReservationStatus
    {
        return $this->status;
    }

    public function setStatus(EventReservationStatus $status): static
    {
        $this->status = $status;

        if ($status === EventReservationStatus::Confirmed) {
            $this->confirmedAt ??= new DateTimeImmutable();
        }

        return $this;
    }

    public function isConfirmed(): bool
    {
        return $this->status === EventReservationStatus::Confirmed;
    }

    public function hasCheckedInParticipant(): bool
    {
        foreach ($this->participants as $participant) {
            if ($participant->isCheckedIn()) {
                return true;
            }
        }

        return false;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $message = trim((string) $message);
        $this->message = $message === '' ? null : $message;

        return $this;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getSubtotal(): int
    {
        return $this->total + $this->discount;
    }

    public function getPromoCode(): ?EventPromoCode
    {
        return $this->promoCode;
    }

    public function getPromoLabel(): ?string
    {
        return $this->promoLabel;
    }

    public function getDiscountRate(): ?int
    {
        return $this->discountRate;
    }

    public function getDiscountAmount(): int
    {
        return $this->discountAmount;
    }

    public function getDiscount(): int
    {
        return $this->discount;
    }

    public function applyPromoCode(EventPromoCode $promoCode): static
    {
        $this->promoCode = $promoCode;
        $this->promoLabel = $promoCode->getCode();
        $this->discountRate = $promoCode->isPercent() ? $promoCode->getValue() : null;
        $this->discountAmount = $promoCode->isPercent() ? 0 : $promoCode->getValue();

        return $this->computeTotal();
    }

    public function discountOn(int $subtotal, int $amount): int
    {
        return $this->discountRate === null
            ? min($subtotal, $amount)
            : (int) round($subtotal * $this->discountRate / 100);
    }

    public function getCurrency(): string
    {
        return $this->currency;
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

    public function getTikoTotal(): int
    {
        return $this->tikoTotal;
    }

    public function setTikoTotal(int $tikoTotal): static
    {
        $this->tikoTotal = $tikoTotal;

        return $this;
    }

    public function isPaidInTikos(): bool
    {
        return $this->payment === EventPayment::Tiko && $this->tikoTotal > 0;
    }

    public function getTikoShare(int $amount): int
    {
        return $this->total === 0 ? 0 : (int) round($this->tikoTotal * $amount / $this->total);
    }

    public function getRefundedAt(): ?DateTimeImmutable
    {
        return $this->refundedAt;
    }

    public function isRefunded(): bool
    {
        return $this->refundedAt !== null;
    }

    public function markRefunded(): static
    {
        $this->refundedAt = new DateTimeImmutable();

        return $this;
    }

    public function getPaidOutAt(): ?DateTimeImmutable
    {
        return $this->paidOutAt;
    }

    public function getConfirmedAt(): ?DateTimeImmutable
    {
        return $this->confirmedAt;
    }

    public function getParticipants(): CollectionInterface
    {
        return $this->participants;
    }

    public function addParticipant(EventReservationParticipant $participant): static
    {
        if (!$this->participants->contains($participant)) {
            $this->participants->add($participant);
            $participant->setReservation($this);
        }

        return $this;
    }

    public function removeParticipant(EventReservationParticipant $participant): static
    {
        $this->participants->removeElement($participant);

        return $this;
    }

    public function getOptions(): CollectionInterface
    {
        return $this->options;
    }

    public function getSharedOptions(): array
    {
        return array_values(array_filter(iterator_to_array($this->options), static fn (EventReservationOption $option): bool => $option->getParticipant() === null));
    }

    public function addOption(EventReservationOption $option): static
    {
        if (!$this->options->contains($option)) {
            $this->options->add($option);
            $option->setReservation($this);
        }

        return $this;
    }

    public function removeOption(EventReservationOption $option): static
    {
        $this->options->removeElement($option);

        return $this;
    }

    public function computeTotal(): static
    {
        $total = 0;

        foreach ($this->participants as $participant) {
            $total += $participant->getPrice();
        }

        foreach ($this->options as $option) {
            $total += $option->getTotal();
        }

        $this->discount = $this->discountOn($total, $this->discountAmount);
        $this->total = $total - $this->discount;

        return $this;
    }
}