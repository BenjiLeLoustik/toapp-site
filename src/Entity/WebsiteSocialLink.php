<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\WebsiteSocialLinkRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteSocialLinkRepository::class)]
#[ORM\Index(columns: ['enabled', 'position'])]
class WebsiteSocialLink
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;

    #[ORM\Column(length: 50)]
    private string $name = '';

    #[ORM\Column(length: 500)]
    private string $url = '';

    #[ORM\Column(type: 'text')]
    private string $icon = '';

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = trim($url);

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
}
