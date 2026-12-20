<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\MemoryPostRepository;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: MemoryPostRepository::class)]
#[ORM\Index(columns: ['event', 'createdAt'])]
class MemoryPost
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(Event::class, nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $author = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;

    #[ORM\OneToMany(MemoryMedia::class, mappedBy: 'post', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $media;

    public function __construct(Event $event, User $author)
    {
        $this->event = $event;
        $this->author = $author;
        $this->media = new ArrayCollection();
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function isWrittenBy(?User $user): bool
    {
        return $user !== null && $this->author?->getId() === $user->getId();
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $content = trim((string) $content);
        $this->content = $content === '' ? null : $content;

        return $this;
    }

    public function getMedia(): CollectionInterface
    {
        return $this->media;
    }

    public function addMedia(MemoryMedia $media): static
    {
        if (!$this->media->contains($media)) {
            $this->media->add($media);
            $media->setPost($this);
        }

        return $this;
    }

    public function hasSingleMedia(): bool
    {
        return count($this->media) === 1;
    }
}
