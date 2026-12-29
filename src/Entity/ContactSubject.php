<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Icon\Enum\Icon;
use App\Repository\ContactSubjectRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: ContactSubjectRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class ContactSubject implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;
    use TranslatableTrait;

    public const DEFAULT_ICON = Icon::MessageCircle->value;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    #[ORM\Column]
    private bool $needsDetail = false;

    public function isNeedsDetail(): bool
    {
        return $this->needsDetail;
    }

    public function setNeedsDetail(bool $needsDetail): static
    {
        $this->needsDetail = $needsDetail;

        return $this;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = trim($icon) ?: self::DEFAULT_ICON;

        return $this;
    }
}
