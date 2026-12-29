<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Repository\WebsiteIconPackItemRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: WebsiteIconPackItemRepository::class)]
#[ORM\Index(columns: ['pack', 'name'], unique: true)]
class WebsiteIconPackItem
{
    use IdTrait;

    #[ORM\ManyToOne(WebsiteIconPack::class, nullable: false, onDelete: 'CASCADE')]
    private ?WebsiteIconPack $pack = null;

    #[ORM\Column(length: 80)]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    private string $svg = '';

    public function getPack(): ?WebsiteIconPack
    {
        return $this->pack;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSvg(): string
    {
        return $this->svg;
    }
}
