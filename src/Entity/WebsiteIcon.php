<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Icon\Enum\IconPack;
use App\Icon\IconReference;
use App\Repository\WebsiteIconRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteIconRepository::class)]
#[ORM\Index(columns: ['pack', 'slug'], unique: true)]
class WebsiteIcon
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\Column(length: 20)]
    private IconPack $pack = IconPack::Svg;

    #[ORM\Column(length: 40)]
    private string $slug = '';

    #[ORM\Column(length: 50)]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    private string $svg = '';

    #[ORM\Column]
    private bool $colored = false;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $author = null;

    public function getReference(): string
    {
        return IconReference::format($this->pack->value, $this->slug);
    }

    public function getPack(): IconPack
    {
        return $this->pack;
    }

    public function setPack(IconPack $pack): static
    {
        $this->pack = $pack;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getSvg(): string
    {
        return $this->svg;
    }

    public function setSvg(string $svg): static
    {
        $this->svg = $svg;

        return $this;
    }

    public function isColored(): bool
    {
        return $this->colored;
    }

    public function setColored(bool $colored): static
    {
        $this->colored = $colored;

        return $this;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(?string $author): static
    {
        $this->author = trim((string) $author) ?: null;

        return $this;
    }
}
