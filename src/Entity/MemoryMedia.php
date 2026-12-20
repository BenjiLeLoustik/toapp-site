<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Memory\Enum\MemoryMediaType;
use App\Repository\MemoryMediaRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: MemoryMediaRepository::class)]
class MemoryMedia
{
    use IdTrait;
    use PositionTrait;

    #[ORM\ManyToOne(MemoryPost::class, inversedBy: 'media', nullable: false, onDelete: 'CASCADE')]
    private ?MemoryPost $post = null;

    #[ORM\Column(length: 10)]
    private MemoryMediaType $type = MemoryMediaType::Image;

    #[ORM\Column]
    private string $path = '';

    public function getPost(): ?MemoryPost
    {
        return $this->post;
    }

    public function setPost(MemoryPost $post): static
    {
        $this->post = $post;

        return $this;
    }

    public function getType(): MemoryMediaType
    {
        return $this->type;
    }

    public function setType(MemoryMediaType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function isVideo(): bool
    {
        return $this->type === MemoryMediaType::Video;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }
}
