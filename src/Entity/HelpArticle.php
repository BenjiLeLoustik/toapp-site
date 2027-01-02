<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Icon\Enum\Icon;
use App\Repository\HelpArticleRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: HelpArticleRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class HelpArticle implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;
    use TranslatableTrait;

    public const DEFAULT_ICON = Icon::FileText->value;

    #[ORM\ManyToOne(HelpCategory::class, nullable: false)]
    private ?HelpCategory $category = null;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    #[ORM\Column]
    private bool $featured = false;

    public function isVisible(): bool
    {
        return $this->isEnabled() && $this->category?->isEnabled() === true;
    }

    public function getCategory(): ?HelpCategory
    {
        return $this->category;
    }

    public function setCategory(HelpCategory $category): static
    {
        $this->category = $category;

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

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): static
    {
        $this->featured = $featured;

        return $this;
    }
}
