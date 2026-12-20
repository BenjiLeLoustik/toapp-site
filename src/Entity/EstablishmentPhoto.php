<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Repository\EstablishmentPhotoRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EstablishmentPhotoRepository::class)]
class EstablishmentPhoto
{
    use IdTrait;
    use PositionTrait;

    #[ORM\ManyToOne(Establishment::class, inversedBy: 'photos', nullable: false, onDelete: 'CASCADE')]
    private ?Establishment $establishment = null;

    #[ORM\Column]
    private string $path = '';

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $caption = null;

    public function getEstablishment(): ?Establishment
    {
        return $this->establishment;
    }

    public function setEstablishment(Establishment $establishment): static
    {
        $this->establishment = $establishment;

        return $this;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    public function getCaption(): ?string
    {
        return $this->caption;
    }

    public function setCaption(?string $caption): static
    {
        $this->caption = $caption;

        return $this;
    }
}
