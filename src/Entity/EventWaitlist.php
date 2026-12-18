<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\EventWaitlistRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventWaitlistRepository::class)]
#[ORM\Index(columns: ['user', 'event'], unique: true)]
#[ORM\Index(columns: ['event', 'createdAt'])]
class EventWaitlist
{
    use IdTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(Event::class, nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $notifiedAt = null;

    public function __construct(User $user, Event $event)
    {
        $this->user = $user;
        $this->event = $event;
        $this->createdAt = new DateTimeImmutable();
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getNotifiedAt(): ?DateTimeImmutable
    {
        return $this->notifiedAt;
    }

    public function markNotified(): static
    {
        $this->notifiedAt = new DateTimeImmutable();

        return $this;
    }
}
