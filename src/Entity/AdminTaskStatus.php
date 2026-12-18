<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Repository\AdminTaskStatusRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: AdminTaskStatusRepository::class)]
#[ORM\Index(columns: ['position'])]
class AdminTaskStatus
{
    use IdTrait;
    use PositionTrait;

    public const DEFAULT_COLOR = '#525252';

    #[ORM\Column(length: 60)]
    private string $name = '';

    #[ORM\Column(length: 7)]
    private string $color = self::DEFAULT_COLOR;

    #[ORM\Column(default: false)]
    private bool $closed = false;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = strtolower($color);

        return $this;
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }

    public function setClosed(bool $closed): static
    {
        $this->closed = $closed;

        return $this;
    }
}
