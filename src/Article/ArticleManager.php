<?php

declare(strict_types=1);

namespace App\Article;

use App\Article\Enum\ArticleStatus;
use App\Entity\Article;
use App\Entity\ArticleCategory;
use App\Entity\User;
use App\Repository\ArticleRepository;
use App\Repository\ArticleCategoryRepository;
use App\Service\ImageStorage;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ContentLocales;
use Closure;
use NeoPHP\Component\Http\Request\UploadedFile;
use Throwable;

class ArticleManager
{
    private const COVER_DIRECTORY = 'uploads/articles';

    private const COVER_WIDTH = 1600;

    private const COVER_HEIGHT = 900;

    public function __construct(
        private ArticleRepository $articles,
        private ArticleCategoryRepository $categories,
        private ImageStorage $images,
        private ContentLocales $locales,
    ) {
    }

    public function find(int $id): Article
    {
        return $this->articles->find($id) ?? throw new NotFoundException('article.not_found');
    }

    public function create(array $data, ?UploadedFile $cover, ?User $author): Article
    {
        $article = (new Article())->setAuthor($author);

        $this->withCover($article, $cover, false, function () use ($article, $data): void {
            $this->applyTranslation($article, $this->locales->source(), $data);
            $this->applySettings($article, $data);
        });

        return $article;
    }

    public function settings(Article $article): array
    {
        return [
            'status' => $article->getStatus()->value,
            'category' => $article->getCategory()?->getId(),
            'removeCover' => false,
        ];
    }

    public function updateSettings(Article $article, array $data, ?UploadedFile $cover): void
    {
        $this->withCover(
            $article,
            $cover,
            (bool) ($data['removeCover'] ?? false),
            fn () => $this->applySettings($article, $data),
        );
    }

    public function translation(Article $article, string $locale): array
    {
        $translation = $article->getTranslation($locale);

        return [
            'title' => $translation?->getTitle(),
            'excerpt' => $translation?->getExcerpt(),
            'content' => $translation?->getContent(),
        ];
    }

    public function saveTranslation(Article $article, string $locale, array $data): void
    {
        $this->applyTranslation($article, $locale, $data);
        $this->articles->save($article, true);
    }

    public function removeTranslation(Article $article, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $article->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $article->removeTranslation($translation);
        $this->articles->save($article, true);
    }

    public function delete(Article $article): void
    {
        $cover = $article->getCoverPath();

        $this->articles->delete($article, true);
        $this->images->remove($cover, self::COVER_DIRECTORY);
    }

    private function applyTranslation(Article $article, string $locale, array $data): void
    {
        $article->getOrCreateTranslation($locale)
            ->setTitle((string) $data['title'])
            ->setExcerpt((string) $data['excerpt'])
            ->setContent((string) $data['content']);
    }

    private function applySettings(Article $article, array $data): void
    {
        $article
            ->setCategory($this->category($data['category'] ?? null))
            ->setStatus(ArticleStatus::from((string) $data['status']));
    }

    private function category(mixed $id): ?ArticleCategory
    {
        if ($id === null || $id === '') {
            return null;
        }

        return $this->categories->find((int) $id) ?? throw new NotFoundException('article.category_not_found');
    }

    private function withCover(Article $article, ?UploadedFile $cover, bool $remove, Closure $apply): void
    {
        $previous = $article->getCoverPath();
        $stored = $cover === null
            ? null
            : $this->images->storeCropped($cover, self::COVER_DIRECTORY, self::COVER_WIDTH, self::COVER_HEIGHT);
        $path = $stored ?? ($remove ? null : $previous);

        try {
            $apply();
            $this->articles->save($article->setCoverPath($path), true);
        } catch (Throwable $exception) {
            $this->images->remove($stored, self::COVER_DIRECTORY);

            throw $exception;
        }

        if ($path !== $previous) {
            $this->images->remove($previous, self::COVER_DIRECTORY);
        }
    }
}
