<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Profile\Enum\UserVoteType;
use App\Repository\UserVoteRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: UserVoteRepository::class)]
#[ORM\Index(columns: ['author', 'target', 'type', 'event'], unique: true)]
#[ORM\Index(columns: ['target', 'type'])]
class UserVote
{
    use IdTrait;
    use TimestampableTrait;

    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $author = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $target = null;

    #[ORM\Column(length: 20)]
    private UserVoteType $type = UserVoteType::Popularity;

    #[ORM\ManyToOne(Event::class, onDelete: 'SET NULL')]
    private ?Event $event = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $rating = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getTarget(): ?User
    {
        return $this->target;
    }

    public function setTarget(User $target): static
    {
        $this->target = $target;

        return $this;
    }

    public function getType(): UserVoteType
    {
        return $this->type;
    }

    public function setType(UserVoteType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getPublicEvent(): ?Event
    {
        if ($this->event === null || !$this->event->isListed()) {
            return null;
        }

        return $this->event->isOrganizedBy($this->target) || $this->target?->isAttendanceVisible() ? $this->event : null;
    }

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(?int $rating): static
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
        $comment = trim((string) $comment);
        $this->comment = $comment === '' ? null : $comment;

        return $this;
    }
}
