<?php

declare(strict_types=1);

namespace App\Entity;

use App\Dashboard\Task\Enum\AdminTaskActivityType;
use App\Entity\Trait\IdTrait;
use App\Repository\AdminTaskActivityRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: AdminTaskActivityRepository::class)]
#[ORM\Index(columns: ['task', 'createdAt'])]
class AdminTaskActivity
{
    use IdTrait;

    #[ORM\ManyToOne(AdminTask::class, nullable: false, onDelete: 'CASCADE')]
    private ?AdminTask $task = null;

    #[ORM\ManyToOne(User::class, nullable: true, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column(length: 20)]
    private AdminTaskActivityType $type = AdminTaskActivityType::Comment;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;

    #[ORM\Column(type: 'json')]
    private array $parameters = [];

    #[ORM\Column(nullable: true)]
    private ?int $minutes = null;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    public function __construct(AdminTask $task, AdminTaskActivityType $type, ?User $author = null)
    {
        $this->task = $task;
        $this->type = $type;
        $this->author = $author;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getTask(): ?AdminTask
    {
        return $this->task;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function isWrittenBy(?User $user): bool
    {
        return $user !== null && $this->author?->getId() === $user->getId();
    }

    public function getType(): AdminTaskActivityType
    {
        return $this->type;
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

    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function setParameters(array $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    public function getMinutes(): ?int
    {
        return $this->minutes;
    }

    public function setMinutes(?int $minutes): static
    {
        $this->minutes = $minutes;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
