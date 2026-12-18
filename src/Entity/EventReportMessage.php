<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Report\Enum\ReportDecision;
use App\Event\Report\Enum\ReportParty;
use App\Repository\EventReportMessageRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventReportMessageRepository::class)]
class EventReportMessage
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(EventReport::class, inversedBy: 'messages', nullable: false, onDelete: 'CASCADE')]
    private ?EventReport $report = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column(length: 20)]
    private ReportParty $recipient = ReportParty::Team;

    #[ORM\Column(length: 20, nullable: true)]
    private ?ReportDecision $decision = null;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    #[ORM\Column]
    private bool $sent = true;

    public function getReport(): ?EventReport
    {
        return $this->report;
    }

    public function setReport(EventReport $report): static
    {
        $this->report = $report;

        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getRecipient(): ReportParty
    {
        return $this->recipient;
    }

    public function setRecipient(ReportParty $recipient): static
    {
        $this->recipient = $recipient;

        return $this;
    }

    public function getDecision(): ?ReportDecision
    {
        return $this->decision;
    }

    public function setDecision(?ReportDecision $decision): static
    {
        $this->decision = $decision;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = trim($content);

        return $this;
    }

    public function isSent(): bool
    {
        return $this->sent;
    }

    public function setSent(bool $sent): static
    {
        $this->sent = $sent;

        return $this;
    }
}
