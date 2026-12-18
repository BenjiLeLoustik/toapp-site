<?php

declare(strict_types=1);

namespace App\Entity;

use App\Dashboard\Task\Enum\AdminTaskPriority;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\AdminTaskRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: AdminTaskRepository::class)]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['source', 'sourceId'])]
class AdminTask
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\Column(length: 150)]
    private string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 20)]
    private AdminTaskPriority $priority = AdminTaskPriority::Normal;

    #[ORM\ManyToOne(AdminTaskStatus::class, nullable: true, onDelete: 'SET NULL')]
    private ?AdminTaskStatus $status = null;

    #[ORM\ManyToOne(AdminTaskSpace::class, nullable: true, onDelete: 'SET NULL')]
    private ?AdminTaskSpace $space = null;

    #[ORM\Column(type: 'json')]
    private array $links = [];

    #[ORM\Column(default: 0)]
    private int $minutesSpent = 0;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $dueAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $completedAt = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $author = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $link = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $source = null;

    #[ORM\Column(nullable: true)]
    private ?int $sourceId = null;

    #[ORM\ManyToMany(User::class, joinTable: 'admin_task_assignee', joinColumn: 'task_id', inverseJoinColumn: 'user_id')]
    private CollectionInterface $assignees;

    public function __construct()
    {
        $this->assignees = new ArrayCollection();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $description = trim((string) $description);
        $this->description = $description === '' ? null : $description;

        return $this;
    }

    public function getPriority(): AdminTaskPriority
    {
        return $this->priority;
    }

    public function setPriority(AdminTaskPriority $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    public function getStatus(): ?AdminTaskStatus
    {
        return $this->status;
    }

    public function setStatus(AdminTaskStatus $status): static
    {
        if (!$status->isClosed()) {
            $this->completedAt = null;
        } elseif (!$this->isDone() || $this->completedAt === null) {
            $this->completedAt = new DateTimeImmutable();
        }

        $this->status = $status;

        return $this;
    }

    public function isDone(): bool
    {
        return $this->status?->isClosed() === true;
    }

    public function getSpace(): ?AdminTaskSpace
    {
        return $this->space;
    }

    public function setSpace(?AdminTaskSpace $space): static
    {
        $this->space = $space;

        return $this;
    }

    public function getLinks(): array
    {
        return $this->links;
    }

    public function addLink(string $url, ?string $label): static
    {
        $label = trim((string) $label);
        $this->links[] = ['url' => trim($url), 'label' => $label === '' ? null : $label];

        return $this;
    }

    public function removeLink(int $index): ?array
    {
        $link = $this->links[$index] ?? null;

        if ($link !== null) {
            unset($this->links[$index]);
            $this->links = array_values($this->links);
        }

        return $link;
    }

    public function getMinutesSpent(): int
    {
        return $this->minutesSpent;
    }

    public function addMinutesSpent(int $minutes): static
    {
        $this->minutesSpent = max(0, $this->minutesSpent + $minutes);

        return $this;
    }

    public function getDueAt(): ?DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function setDueAt(?DateTimeImmutable $dueAt): static
    {
        $this->dueAt = $dueAt;

        return $this;
    }

    public function isOverdue(): bool
    {
        return !$this->isDone() && $this->dueAt !== null && $this->dueAt < new DateTimeImmutable('today');
    }

    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function getSourceId(): ?int
    {
        return $this->sourceId;
    }

    public function isAutomatic(): bool
    {
        return $this->source !== null;
    }

    public function linkTo(string $source, int $sourceId, string $link): static
    {
        $this->source = $source;
        $this->sourceId = $sourceId;
        $this->link = $link;

        return $this;
    }

    public function getAssignees(): CollectionInterface
    {
        return $this->assignees;
    }

    public function isAssignedTo(?User $user): bool
    {
        foreach ($this->assignees as $assignee) {
            if ($user !== null && $assignee->getId() === $user->getId()) {
                return true;
            }
        }

        return false;
    }

    public function setAssignees(array $users): static
    {
        foreach (iterator_to_array($this->assignees, false) as $assignee) {
            if (!in_array($assignee, $users, true)) {
                $this->assignees->removeElement($assignee);
            }
        }

        foreach ($users as $user) {
            if (!$this->assignees->contains($user)) {
                $this->assignees->add($user);
            }
        }

        return $this;
    }
}
