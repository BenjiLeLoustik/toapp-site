<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\EstablishmentReviewRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EstablishmentReviewRepository::class)]
#[ORM\Index(columns: ['establishment', 'author'], unique: true)]
class EstablishmentReview
{
    use IdTrait;
    use TimestampableTrait;

    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    #[ORM\ManyToOne(Establishment::class, nullable: false, onDelete: 'CASCADE')]
    private ?Establishment $establishment = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $author = null;

    #[ORM\Column(type: 'smallint')]
    private int $rating = self::MAX_RATING;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reply = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $repliedAt = null;

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(Establishment $establishment): static
    {
        $this->establishment = $establishment;

        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function setRating(int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = trim((string) $comment) ?: null;

        return $this;
    }

    public function getReply(): ?string
    {
        return $this->reply;
    }

    public function getRepliedAt(): ?DateTimeImmutable
    {
        return $this->repliedAt;
    }

    public function setReply(?string $reply): static
    {
        $this->reply = trim((string) $reply) ?: null;
        $this->repliedAt = $this->reply === null ? null : new DateTimeImmutable();

        return $this;
    }

    public function isWrittenBy(?User $user): bool
    {
        return $user !== null && $this->author?->getId() === $user->getId();
    }
}
