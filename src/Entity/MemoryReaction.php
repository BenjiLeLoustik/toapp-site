<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Memory\Enum\MemoryReaction as Reaction;
use App\Repository\MemoryReactionRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: MemoryReactionRepository::class)]
#[ORM\Index(columns: ['user', 'target'], unique: true)]
#[ORM\Index(columns: ['target'])]
class MemoryReaction
{
    use IdTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 30)]
    private string $target = '';

    #[ORM\ManyToOne(MemoryPost::class, onDelete: 'CASCADE')]
    private ?MemoryPost $post = null;

    #[ORM\ManyToOne(MemoryMedia::class, onDelete: 'CASCADE')]
    private ?MemoryMedia $media = null;

    #[ORM\ManyToOne(MemoryComment::class, onDelete: 'CASCADE')]
    private ?MemoryComment $comment = null;

    #[ORM\Column(length: 10)]
    private Reaction $type = Reaction::Party;

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    public function __construct(User $user, string $target, ?MemoryPost $post, ?MemoryMedia $media, ?MemoryComment $comment)
    {
        $this->user = $user;
        $this->target = $target;
        $this->post = $post;
        $this->media = $media;
        $this->comment = $comment;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getTarget(): string
    {
        return $this->target;
    }

    public function getType(): Reaction
    {
        return $this->type;
    }

    public function setType(Reaction $type): static
    {
        $this->type = $type;
        $this->createdAt = new DateTimeImmutable();

        return $this;
    }
}
