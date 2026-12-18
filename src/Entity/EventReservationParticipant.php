<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\EventReservationParticipantRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventReservationParticipantRepository::class)]
#[ORM\Index(columns: ['token'], unique: true)]
class EventReservationParticipant
{
    use IdTrait;

    private const TOKEN_BYTES = 16;

    #[ORM\ManyToOne(EventReservation::class, inversedBy: 'participants', nullable: false, onDelete: 'CASCADE')]
    private ?EventReservation $reservation = null;

    #[ORM\ManyToOne(EventTicket::class, onDelete: 'SET NULL')]
    private ?EventTicket $ticket = null;

    #[ORM\Column(length: 100)]
    private string $ticketName = '';

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(length: 100)]
    private string $firstName = '';

    #[ORM\Column(length: 100)]
    private string $lastName = '';

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $birthDate = null;

    #[ORM\Column(length: 32)]
    private string $token;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $checkedInAt = null;

    #[ORM\OneToMany(EventReservationOption::class, mappedBy: 'participant')]
    private CollectionInterface $options;

    public function __construct()
    {
        $this->token = bin2hex(random_bytes(self::TOKEN_BYTES));
        $this->options = new ArrayCollection();
    }

    public function getReservation(): ?EventReservation
    {
        return $this->reservation;
    }

    public function setReservation(?EventReservation $reservation): static
    {
        $this->reservation = $reservation;

        return $this;
    }

    public function getTicket(): ?EventTicket
    {
        return $this->ticket;
    }

    public function setTicket(EventTicket $ticket): static
    {
        $this->ticket = $ticket;
        $this->ticketName = $ticket->getName();
        $this->price = $ticket->getPrice();

        return $this;
    }

    public function getTicketName(): string
    {
        return $this->ticketName;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = trim($firstName);

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = trim($lastName);

        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getBirthDate(): ?DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function setBirthDate(?DateTimeImmutable $birthDate): static
    {
        $this->birthDate = $birthDate;

        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function renewToken(): static
    {
        $this->token = bin2hex(random_bytes(self::TOKEN_BYTES));

        return $this;
    }

    public function getCheckedInAt(): ?DateTimeImmutable
    {
        return $this->checkedInAt;
    }

    public function checkIn(): static
    {
        $this->checkedInAt ??= new DateTimeImmutable();

        return $this;
    }

    public function isCheckedIn(): bool
    {
        return $this->checkedInAt !== null;
    }

    public function getOptions(): CollectionInterface
    {
        return $this->options;
    }
}