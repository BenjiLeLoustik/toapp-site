<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Repository\ArticleCategoryTranslationRepository;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity(repository: ArticleCategoryTranslationRepository::class)]
#[ORM\Index(columns: ['locale', 'slug'], unique: true)]
class ArticleCategoryTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;
    use SlugTrait;

    #[ORM\Column(length: 100)]
    private string $name = '';

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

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
