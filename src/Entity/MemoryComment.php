<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\MemoryCommentRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: MemoryCommentRepository::class)]
#[ORM\Index(columns: ['post', 'media', 'createdAt'])]
class MemoryComment
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(MemoryPost::class, nullable: false, onDelete: 'CASCADE')]
    private ?MemoryPost $post = null;

    #[ORM\ManyToOne(MemoryMedia::class, onDelete: 'CASCADE')]
    private ?MemoryMedia $media = null;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $author = null;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    public function __construct(MemoryPost $post, ?MemoryMedia $media, User $author, string $content)
    {
        $this->post = $post;
        $this->media = $media;
        $this->author = $author;
        $this->content = trim($content);
    }

    public function getPost(): ?MemoryPost
    {
        return $this->post;
    }

    public function getMedia(): ?MemoryMedia
    {
        return $this->media;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function isWrittenBy(?User $user): bool
    {
        return $user !== null && $this->author?->getId() === $user->getId();
    }

    public function getContent(): string
    {
        return $this->content;
    }
}
