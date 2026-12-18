<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Report\Enum\ReportDecision;
use App\Event\Report\Enum\ReportReason;
use App\Event\Report\Enum\ReportStatus;
use App\Repository\EventReportRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventReportRepository::class)]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['sourceHash', 'createdAt'])]
class EventReport
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(Event::class, onDelete: 'SET NULL')]
    private ?Event $event = null;

    #[ORM\Column(length: 150)]
    private string $eventTitle = '';

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $organizer = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $reporter = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 20)]
    private ReportReason $reason = ReportReason::Other;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column(length: 20)]
    private ReportStatus $status = ReportStatus::Pending;

    #[ORM\Column(length: 20, nullable: true)]
    private ?ReportDecision $decision = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $decidedAt = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $decidedBy = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $sourceHash = null;

    #[ORM\OneToMany(EventReportMessage::class, mappedBy: 'report', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['id' => 'DESC'])]
    private CollectionInterface $messages;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(Event $event): static
    {
        $this->event = $event;
        $this->eventTitle = $event->getTitle();
        $this->organizer = $event->getOrganizer();

        return $this;
    }

    public function getEventTitle(): string
    {
        return $this->event?->getTitle() ?? $this->eventTitle;
    }

    public function getOrganizer(): ?User
    {
        return $this->organizer;
    }

    public function getReporter(): ?User
    {
        return $this->reporter;
    }

    public function setReporter(?User $reporter): static
    {
        $this->reporter = $reporter;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->reporter?->getEmail() ?? $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getReason(): ReportReason
    {
        return $this->reason;
    }

    public function setReason(ReportReason $reason): static
    {
        $this->reason = $reason;

        return $this;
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

    public function getStatus(): ReportStatus
    {
        return $this->status;
    }

    public function isClosed(): bool
    {
        return $this->status === ReportStatus::Closed;
    }

    public function start(): static
    {
        if ($this->status === ReportStatus::Pending) {
            $this->status = ReportStatus::InProgress;
        }

        return $this;
    }

    public function close(ReportDecision $decision, ?User $author): static
    {
        $this->status = ReportStatus::Closed;
        $this->decision = $decision;
        $this->decidedAt = new DateTimeImmutable();
        $this->decidedBy = $author;

        return $this;
    }

    public function reopen(): static
    {
        $this->status = ReportStatus::InProgress;
        $this->decision = null;
        $this->decidedAt = null;
        $this->decidedBy = null;

        return $this;
    }

    public function getDecision(): ?ReportDecision
    {
        return $this->decision;
    }

    public function getDecidedAt(): ?DateTimeImmutable
    {
        return $this->decidedAt;
    }

    public function getDecidedBy(): ?User
    {
        return $this->decidedBy;
    }

    public function setSourceHash(?string $sourceHash): static
    {
        $this->sourceHash = $sourceHash;

        return $this;
    }

    public function getMessages(): CollectionInterface
    {
        return $this->messages;
    }

    public function addMessage(EventReportMessage $message): static
    {
        $this->messages->add($message->setReport($this));

        return $this;
    }
}
