<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Repository\CategoryTranslationRepository;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity(repository: CategoryTranslationRepository::class)]
#[ORM\Index(columns: ['locale', 'slug'], unique: true)]
class CategoryTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;
    use SlugTrait;

    #[ORM\Column(length: 100)]
    private string $name = '';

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

    protected function getSlugSource(): ?string
    {
        return $this->name;
    }

    protected function getSlugScope(): array
    {
        return ['locale' => $this->getLocale()];
    }
}
