<?php

declare(strict_types=1);

namespace App\Page;

use App\Entity\WebsitePage;
use App\Repository\WebsitePageRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ContentLocales;

class PageManager
{
    public function __construct(
        private WebsitePageRepository $pages,
        private ContentLocales $locales,
    ) {
    }

    public function find(int $id): WebsitePage
    {
        return $this->pages->find($id) ?? throw new NotFoundException('page.not_found');
    }

    public function setEnabled(WebsitePage $page, bool $enabled): void
    {
        $this->pages->save($page->setEnabled($enabled), true);
    }

    public function translation(WebsitePage $page, string $locale): array
    {
        $translation = $page->getTranslation($locale);

        return [
            'title' => $translation?->getTitle(),
            'description' => $translation?->getDescription(),
            'content' => $translation?->getContent(),
        ];
    }

    public function saveTranslation(WebsitePage $page, string $locale, array $data): void
    {
        $page->getOrCreateTranslation($locale)
            ->setTitle((string) $data['title'])
            ->setDescription((string) $data['description'])
            ->setContent((string) $data['content']);
        $this->pages->save($page, true);
    }

    public function removeTranslation(WebsitePage $page, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $page->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $page->removeTranslation($translation);
        $this->pages->save($page, true);
    }
}
