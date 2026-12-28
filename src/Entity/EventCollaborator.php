<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Team\Enum\TeamRole;
use App\Helper\StringHelper;
use App\Repository\EventCollaboratorRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventCollaboratorRepository::class)]
#[ORM\Index(columns: ['event', 'email'], unique: true)]
#[ORM\Index(columns: ['token'], unique: true)]
class EventCollaborator
{
    use IdTrait;
    use TimestampableTrait;

    private const TOKEN_BYTES = 32;

    #[ORM\ManyToOne(Event::class, nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\ManyToOne(User::class, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 20)]
    private TeamRole $role = TeamRole::Scanner;

    #[ORM\Column]
    private bool $allDates = false;

    #[ORM\Column(length: 64)]
    private string $token;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $acceptedAt = null;

    public function __construct()
    {
        $this->token = StringHelper::token(self::TOKEN_BYTES);
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(Event $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = EventInvitation::normalize($email);

        return $this;
    }

    public function getRole(): TeamRole
    {
        return $this->role;
    }

    public function setRole(TeamRole $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function isForAllDates(): bool
    {
        return $this->allDates;
    }

    public function setAllDates(bool $allDates): static
    {
        $this->allDates = $allDates;

        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getAcceptedAt(): ?DateTimeImmutable
    {
        return $this->acceptedAt;
    }

    public function isAccepted(): bool
    {
        return $this->acceptedAt !== null;
    }

    public function accept(User $user): static
    {
        $this->user = $user;
        $this->acceptedAt = new DateTimeImmutable();

        return $this;
    }
}
