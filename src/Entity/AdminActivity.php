<?php

declare(strict_types=1);

namespace App\Entity;

use App\Access\Enum\AdminPermission;
use App\Activity\Enum\ActivityType;
use App\Entity\Trait\IdTrait;
use App\Repository\AdminActivityRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: AdminActivityRepository::class)]
#[ORM\Index(columns: ['createdAt'])]
#[ORM\Index(columns: ['type'])]
#[ORM\Index(columns: ['section', 'subjectId'])]
class AdminActivity
{
    use IdTrait;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\ManyToOne(AdminRole::class, onDelete: 'SET NULL')]
    private ?AdminRole $role = null;

    #[ORM\Column(length: 200)]
    private string $userName = '';

    #[ORM\Column(length: 30)]
    private ActivityType $type = ActivityType::Update;

    #[ORM\Column(length: 40, nullable: true)]
    private ?AdminPermission $section = null;

    #[ORM\Column(nullable: true)]
    private ?int $subjectId = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $subjectName = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $locale = null;

    #[ORM\Column(type: 'json')]
    private array $changes = [];

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getRole(): ?AdminRole
    {
        return $this->role;
    }

    public function getUserName(): string
    {
        return $this->userName;
    }

    public function getType(): ActivityType
    {
        return $this->type;
    }

    public function getSection(): ?AdminPermission
    {
        return $this->section;
    }

    public function getSubjectId(): ?int
    {
        return $this->subjectId;
    }

    public function getSubjectName(): ?string
    {
        return $this->subjectName;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }
}
