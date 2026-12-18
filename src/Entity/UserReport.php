<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Profile\Report\Enum\UserReportReason;
use App\Profile\Report\Enum\UserReportStatus;
use App\Repository\UserReportRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: UserReportRepository::class)]
#[ORM\Index(columns: ['status'])]
class UserReport
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $target = null;

    #[ORM\Column(length: 201)]
    private string $targetName = '';

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $reporter = null;

    #[ORM\ManyToOne(UserVote::class, onDelete: 'SET NULL')]
    private ?UserVote $review = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reviewComment = null;

    #[ORM\Column]
    private bool $aboutReview = false;

    #[ORM\Column(length: 20)]
    private UserReportReason $reason = UserReportReason::Other;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column(length: 20)]
    private UserReportStatus $status = UserReportStatus::Pending;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $closedBy = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $closedAt = null;

    public function getTarget(): ?User
    {
        return $this->target;
    }

    public function setTarget(User $target): static
    {
        $this->target = $target;
        $this->targetName = $target->getFullName();

        return $this;
    }

    public function getTargetName(): string
    {
        return $this->target?->getFullName() ?: $this->targetName;
    }

    public function getReporter(): ?User
    {
        return $this->reporter;
    }

    public function setReporter(User $reporter): static
    {
        $this->reporter = $reporter;

        return $this;
    }

    public function getReview(): ?UserVote
    {
        return $this->review;
    }

    public function setReview(UserVote $review): static
    {
        $this->review = $review;
        $this->reviewComment = $review->getComment();
        $this->aboutReview = true;

        return $this;
    }

    public function clearReview(): static
    {
        $this->review = null;

        return $this;
    }

    public function getReviewComment(): ?string
    {
        return $this->reviewComment;
    }

    public function isAboutReview(): bool
    {
        return $this->aboutReview;
    }

    public function getReason(): UserReportReason
    {
        return $this->reason;
    }

    public function setReason(UserReportReason $reason): static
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
        $this->message = trim((string) $message) ?: null;

        return $this;
    }

    public function getStatus(): UserReportStatus
    {
        return $this->status;
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    public function close(UserReportStatus $status, ?User $author): static
    {
        $this->status = $status;
        $this->closedBy = $author;
        $this->closedAt = new DateTimeImmutable();

        return $this;
    }

    public function getClosedBy(): ?User
    {
        return $this->closedBy;
    }

    public function getClosedAt(): ?DateTimeImmutable
    {
        return $this->closedAt;
    }
}
