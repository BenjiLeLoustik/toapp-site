<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\HelpFeedbackRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: HelpFeedbackRepository::class)]
#[ORM\Index(columns: ['createdAt'])]
class HelpFeedback
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\ManyToOne(HelpArticle::class, nullable: false, onDelete: 'CASCADE')]
    private ?HelpArticle $article = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column]
    private bool $helpful = true;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $comment = null;

    public function getArticle(): ?HelpArticle
    {
        return $this->article;
    }

    public function setArticle(HelpArticle $article): static
    {
        $this->article = $article;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function isHelpful(): bool
    {
        return $this->helpful;
    }

    public function setHelpful(bool $helpful): static
    {
        $this->helpful = $helpful;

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
}
