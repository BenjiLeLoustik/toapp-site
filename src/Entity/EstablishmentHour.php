<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Repository\EstablishmentHourRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EstablishmentHourRepository::class)]
class EstablishmentHour
{
    use IdTrait;
    use PositionTrait;

    #[ORM\ManyToOne(Establishment::class, inversedBy: 'hours', nullable: false, onDelete: 'CASCADE')]
    private ?Establishment $establishment = null;

    #[ORM\Column(type: 'smallint')]
    private int $day = 1;

    #[ORM\Column(length: 5)]
    private string $opensAt = '00:00';

    #[ORM\Column(length: 5)]
    private string $closesAt = '00:00';

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(Establishment $establishment): static
    {
        $this->establishment = $establishment;

        return $this;
    }

    public function getDay(): int
    {
        return $this->day;
    }

    public function setDay(int $day): static
    {
        $this->day = $day;

        return $this;
    }

    public function getOpensAt(): string
    {
        return $this->opensAt;
    }

    public function setOpensAt(string $opensAt): static
    {
        $this->opensAt = $opensAt;

        return $this;
    }

    public function getClosesAt(): string
    {
        return $this->closesAt;
    }

    public function setClosesAt(string $closesAt): static
    {
        $this->closesAt = $closesAt;

        return $this;
    }

    public function isOvernight(): bool
    {
        return $this->closesAt <= $this->opensAt;
    }
}
