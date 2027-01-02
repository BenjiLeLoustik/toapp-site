<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Repository\HelpArticleTranslationRepository;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity(repository: HelpArticleTranslationRepository::class)]
#[ORM\Index(columns: ['locale', 'slug'], unique: true)]
class HelpArticleTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;
    use SlugTrait;

    #[ORM\Column(length: 150)]
    private string $title = '';

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $excerpt = null;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    protected function getSlugSource(): ?string
    {
        return $this->title;
    }

    protected function getSlugScope(): array
    {
        return ['locale' => $this->getLocale()];
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getExcerpt(): ?string
    {
        return $this->excerpt;
    }

    public function setExcerpt(?string $excerpt): static
    {
        $this->excerpt = trim((string) $excerpt) ?: null;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = trim($content);

        return $this;
    }
}
