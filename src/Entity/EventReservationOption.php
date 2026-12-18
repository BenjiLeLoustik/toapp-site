<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\EventReservationOptionRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventReservationOptionRepository::class)]
class EventReservationOption
{
    use IdTrait;

    #[ORM\ManyToOne(EventReservation::class, inversedBy: 'options', nullable: false, onDelete: 'CASCADE')]
    private ?EventReservation $reservation = null;

    #[ORM\ManyToOne(EventReservationParticipant::class, inversedBy: 'options', onDelete: 'CASCADE')]
    private ?EventReservationParticipant $participant = null;

    #[ORM\ManyToOne(EventOption::class, onDelete: 'SET NULL')]
    private ?EventOption $option = null;

    #[ORM\Column(length: 80)]
    private string $name = '';

    #[ORM\Column(type: 'smallint')]
    private int $quantity = 1;

    #[ORM\Column]
    private int $unitPrice = 0;

    public function getReservation(): ?EventReservation
    {
        return $this->reservation;
    }

    public function setReservation(?EventReservation $reservation): static
    {
        $this->reservation = $reservation;

        return $this;
    }

    public function getParticipant(): ?EventReservationParticipant
    {
        return $this->participant;
    }

    public function setParticipant(?EventReservationParticipant $participant): static
    {
        $this->participant = $participant;

        return $this;
    }

    public function getOption(): ?EventOption
    {
        return $this->option;
    }

    public function setOption(EventOption $option): static
    {
        $this->option = $option;
        $this->name = $option->getName();
        $this->unitPrice = $option->getPrice();

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = max(1, $quantity);

        return $this;
    }

    public function getUnitPrice(): int
    {
        return $this->unitPrice;
    }

    public function getTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }
}