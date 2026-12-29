<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Icon\Enum\Icon;
use App\Repository\AdminTaskSpaceRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: AdminTaskSpaceRepository::class)]
#[ORM\Index(columns: ['position'])]
class AdminTaskSpace
{
    use IdTrait;
    use PositionTrait;

    public const DEFAULT_COLOR = '#4f46e5';

    public const DEFAULT_ICON = Icon::Folder->value;

    #[ORM\Column(length: 60)]
    private string $name = '';

    #[ORM\Column(length: 7)]
    private string $color = self::DEFAULT_COLOR;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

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

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $description = trim((string) $description);
        $this->description = $description === '' ? null : $description;

        return $this;
    }
}
