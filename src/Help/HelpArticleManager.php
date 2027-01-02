<?php

declare(strict_types=1);

namespace App\Help;

use App\Audience\Enum\AudienceSubject;
use App\Entity\HelpArticle;
use App\Entity\HelpCategory;
use App\Repository\ContentStatRepository;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpCategoryRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class HelpArticleManager
{
    public function __construct(
        private HelpArticleRepository $articles,
        private HelpCategoryRepository $categories,
        private ContentStatRepository $audience,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): HelpArticle
    {
        return $this->articles->find($id) ?? throw new NotFoundException('help.not_found');
    }

    public function create(array $data): HelpArticle
    {
        $article = (new HelpArticle())->setPosition($this->sorter->next($this->articles));

        $this->applyTranslation($article, $this->locales->source(), $data);
        $this->applySettings($article, $data);
        $this->articles->save($article, true);

        return $article;
    }

    public function settings(HelpArticle $article): array
    {
        return [
            'category' => $article->getCategory()?->getId(),
            'icon' => $article->getIcon(),
            'featured' => $article->isFeatured(),
            'enabled' => $article->isEnabled(),
        ];
    }

    public function updateSettings(HelpArticle $article, array $data): void
    {
        $this->applySettings($article, $data);
        $this->articles->save($article, true);
    }

    public function translation(HelpArticle $article, string $locale): array
    {
        $translation = $article->getTranslation($locale);

        return [
            'title' => $translation?->getTitle(),
            'excerpt' => $translation?->getExcerpt(),
            'content' => $translation?->getContent(),
        ];
    }

    public function saveTranslation(HelpArticle $article, string $locale, array $data): void
    {
        $this->applyTranslation($article, $locale, $data);
        $this->articles->save($article, true);
    }

    public function removeTranslation(HelpArticle $article, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $article->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $article->removeTranslation($translation);
        $this->articles->save($article, true);
    }

    public function delete(HelpArticle $article): void
    {
        $this->audience->forget(AudienceSubject::HelpArticle, (int) $article->getId());
        $this->articles->delete($article, true);
    }

    private function applyTranslation(HelpArticle $article, string $locale, array $data): void
    {
        $article->getOrCreateTranslation($locale)
            ->setTitle((string) $data['title'])
            ->setExcerpt((string) $data['excerpt'])
            ->setContent((string) $data['content']);
    }

    private function applySettings(HelpArticle $article, array $data): void
    {
        $article
            ->setCategory($this->category((int) $data['category']))
            ->setIcon((string) $data['icon'])
            ->setFeatured((bool) $data['featured'])
            ->setEnabled((bool) $data['enabled']);
    }

    private function category(int $id): HelpCategory
    {
        return $this->categories->find($id) ?? throw new NotFoundException('help.category_not_found');
    }
}
