<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\UserNotificationRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: UserNotificationRepository::class)]
#[ORM\Index(columns: ['user', 'readAt'])]
#[ORM\Index(columns: ['user', 'createdAt'])]
class UserNotification
{
    use IdTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 60)]
    private string $type = '';

    #[ORM\Column(type: 'json')]
    private array $parameters = [];

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $url = null;

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $readAt = null;

    public function __construct(User $user, string $type, array $parameters, ?string $url)
    {
        $this->user = $user;
        $this->type = $type;
        $this->parameters = $parameters;
        $this->url = $url;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getReadAt(): ?DateTimeImmutable
    {
        return $this->readAt;
    }

    public function isRead(): bool
    {
        return $this->readAt !== null;
    }

    public function markRead(): static
    {
        $this->readAt ??= new DateTimeImmutable();

        return $this;
    }
}
