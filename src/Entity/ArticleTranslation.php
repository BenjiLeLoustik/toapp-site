<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Repository\ArticleTranslationRepository;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslationTrait;

#[ORM\Entity(repository: ArticleTranslationRepository::class)]
#[ORM\Index(columns: ['locale', 'slug'], unique: true)]
class ArticleTranslation implements TranslationInterface
{
    use IdTrait;
    use TranslationTrait;
    use SlugTrait;

    private const WORDS_PER_MINUTE = 200;

    #[ORM\Column(length: 150)]
    private string $title = '';

    #[ORM\Column(length: 300)]
    private string $excerpt = '';

    #[ORM\Column(type: 'text')]
    private string $content = '';

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $title = trim($title);
        $article = $this->getTranslatable();

        if ($article instanceof Article && $article->getPublishedAt() === null && $title !== $this->title) {
            $this->slug = '';
        }

        $this->title = $title;

        return $this;
    }

    public function getExcerpt(): string
    {
        return $this->excerpt;
    }

    public function setExcerpt(string $excerpt): static
    {
        $this->excerpt = trim($excerpt);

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

    public function getReadingTime(): int
    {
        $words = preg_split('/\s+/u', $this->content, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / self::WORDS_PER_MINUTE));
    }

    protected function getSlugSource(): ?string
    {
        return $this->title;
    }

    protected function getSlugScope(): array
    {
        return ['locale' => $this->getLocale()];
    }
}
