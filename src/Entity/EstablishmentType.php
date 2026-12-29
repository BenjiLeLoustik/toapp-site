<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Icon\Enum\Icon;
use App\Repository\EstablishmentTypeRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: EstablishmentTypeRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class EstablishmentType implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;
    use TranslatableTrait;

    public const DEFAULT_ICON = Icon::Store->value;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = trim($icon) ?: self::DEFAULT_ICON;

        return $this;
    }

    public function getName(): string
    {
        return $this->translate()?->getName() ?? '';
    }
}
