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

    #[ORM\ManyToOne(EstablishmentReview::class, onDelete: 'SET NULL')]
    private ?EstablishmentReview $establishmentReview = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $establishmentReviewUrl = null;

    #[ORM\Column]
    private bool $aboutEstablishmentReview = false;

    #[ORM\ManyToOne(MemoryPost::class, onDelete: 'SET NULL')]
    private ?MemoryPost $memoryPost = null;

    #[ORM\ManyToOne(MemoryComment::class, onDelete: 'SET NULL')]
    private ?MemoryComment $memoryComment = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $memoryContent = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $memoryUrl = null;

    #[ORM\Column]
    private bool $aboutMemory = false;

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

    public function setEstablishmentReview(EstablishmentReview $review, string $url): static
    {
        $this->establishmentReview = $review;
        $this->reviewComment = $review->getComment();
        $this->establishmentReviewUrl = $url;
        $this->aboutEstablishmentReview = true;

        return $this;
    }

    public function clearEstablishmentReview(): static
    {
        $this->establishmentReview = null;

        return $this;
    }

    public function getEstablishmentReview(): ?EstablishmentReview
    {
        return $this->establishmentReview;
    }

    public function getEstablishmentReviewUrl(): ?string
    {
        return $this->establishmentReviewUrl;
    }

    public function isAboutEstablishmentReview(): bool
    {
        return $this->aboutEstablishmentReview;
    }

    public function setMemory(MemoryPost $post, ?MemoryComment $comment, string $url): static
    {
        $this->memoryPost = $comment === null ? $post : null;
        $this->memoryComment = $comment;
        $this->memoryContent = $comment?->getContent() ?? $post->getContent() ?? '';
        $this->memoryUrl = $url;
        $this->aboutMemory = true;

        return $this;
    }

    public function clearMemory(): static
    {
        $this->memoryPost = null;
        $this->memoryComment = null;

        return $this;
    }

    public function getMemoryPost(): ?MemoryPost
    {
        return $this->memoryPost;
    }

    public function getMemoryComment(): ?MemoryComment
    {
        return $this->memoryComment;
    }

    public function hasMemoryContent(): bool
    {
        return $this->memoryPost !== null || $this->memoryComment !== null;
    }

    public function getMemoryContent(): ?string
    {
        return $this->memoryContent;
    }

    public function getMemoryUrl(): ?string
    {
        return $this->memoryUrl;
    }

    public function isAboutMemory(): bool
    {
        return $this->aboutMemory;
    }

    public function isAboutMemoryComment(): bool
    {
        return $this->aboutMemory && str_contains((string) $this->memoryUrl, '#memory-comment-');
    }

    public function getAbout(): string
    {
        return match (true) {
            $this->aboutMemory => 'memory',
            $this->aboutEstablishmentReview => 'establishment_review',
            $this->aboutReview => 'review',
            default => 'profile',
        };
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
