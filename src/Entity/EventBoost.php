<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\BoostFormat;
use App\Repository\EventBoostRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventBoostRepository::class)]
#[ORM\Index(columns: ['reference'], unique: true)]
class EventBoost
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(Event::class, onDelete: 'SET NULL')]
    private ?Event $event = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private string $eventTitle;

    #[ORM\Column(length: 20)]
    private string $reference;

    #[ORM\Column(length: 20)]
    private BoostFormat $format;

    #[ORM\Column(type: 'smallint')]
    private int $days;

    #[ORM\Column]
    private int $amount;

    #[ORM\Column]
    private DateTimeImmutable $startsAt;

    #[ORM\Column]
    private DateTimeImmutable $endsAt;

    #[ORM\Column]
    private int $refundedAmount = 0;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $stoppedAt = null;

    public function __construct(Event $event, User $user, BoostOffer $offer, string $reference, DateTimeImmutable $startsAt)
    {
        $this->event = $event;
        $this->user = $user;
        $this->eventTitle = (string) $event->getTitle();
        $this->reference = $reference;
        $this->format = $offer->getFormat();
        $this->days = $offer->getDays();
        $this->amount = $offer->getPrice();
        $this->startsAt = $startsAt;
        $this->endsAt = $startsAt->modify(sprintf('+%d days', $offer->getDays()));
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getEventTitle(): string
    {
        return $this->eventTitle;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getFormat(): BoostFormat
    {
        return $this->format;
    }

    public function getDays(): int
    {
        return $this->days;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getStartsAt(): DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function getRefundedAmount(): int
    {
        return $this->refundedAmount;
    }

    public function getState(): string
    {
        $now = new DateTimeImmutable();

        return match (true) {
            $this->stoppedAt !== null => 'stopped',
            $this->endsAt <= $now => 'finished',
            $this->startsAt > $now => 'planned',
            default => 'active',
        };
    }

    public function unusedAmount(DateTimeImmutable $now): int
    {
        if ($this->stoppedAt !== null || $this->endsAt <= $now) {
            return 0;
        }

        $length = $this->endsAt->getTimestamp() - $this->startsAt->getTimestamp();
        $left = $this->endsAt->getTimestamp() - max($now->getTimestamp(), $this->startsAt->getTimestamp());

        return intdiv($this->amount * $left, $length);
    }

    public function stop(int $refundedAmount, DateTimeImmutable $now): static
    {
        $this->refundedAmount = $refundedAmount;
        $this->stoppedAt = $now;

        return $this;
    }
}
