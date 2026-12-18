<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Newsletter\Enum\NewsletterStatus;
use App\Repository\NewsletterRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: NewsletterRepository::class)]
class Newsletter implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use TranslatableTrait;

    #[ORM\ManyToOne(User::class, nullable: true, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column(length: 20)]
    private NewsletterStatus $status = NewsletterStatus::Draft;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $startedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $sentAt = null;

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getStatus(): NewsletterStatus
    {
        return $this->status;
    }

    public function isDraft(): bool
    {
        return $this->status === NewsletterStatus::Draft;
    }

    public function isSending(): bool
    {
        return $this->status === NewsletterStatus::Sending;
    }

    public function start(): static
    {
        $this->status = NewsletterStatus::Sending;
        $this->startedAt ??= new DateTimeImmutable();

        return $this;
    }

    public function finish(): static
    {
        $this->status = NewsletterStatus::Sent;
        $this->sentAt = new DateTimeImmutable();

        return $this;
    }

    public function getStartedAt(): ?DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getSentAt(): ?DateTimeImmutable
    {
        return $this->sentAt;
    }
}
