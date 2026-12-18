<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Helper\StringHelper;
use App\Repository\EventInvitationRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventInvitationRepository::class)]
#[ORM\Index(columns: ['event', 'email'], unique: true)]
#[ORM\Index(columns: ['token'], unique: true)]
class EventInvitation
{
    use IdTrait;
    use TimestampableTrait;

    private const TOKEN_BYTES = 32;

    #[ORM\ManyToOne(Event::class, nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\ManyToOne(User::class, nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 64)]
    private string $token;

    public function __construct()
    {
        $this->token = StringHelper::token(self::TOKEN_BYTES);
    }

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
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

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = self::normalize($email);

        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }
}
