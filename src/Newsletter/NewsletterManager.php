<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Entity\Newsletter;
use App\Entity\User;
use App\Repository\NewsletterRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ContentLocales;

class NewsletterManager
{
    public function __construct(
        private NewsletterRepository $newsletters,
        private ContentLocales $locales,
    ) {
    }

    public function find(int $id): Newsletter
    {
        return $this->newsletters->find($id) ?? throw new NotFoundException('newsletter.not_found');
    }

    public function create(array $data, ?User $author): Newsletter
    {
        $newsletter = (new Newsletter())->setAuthor($author);
        $this->saveTranslation($newsletter, $this->locales->source(), $data);

        return $newsletter;
    }

    public function translation(Newsletter $newsletter, string $locale): array
    {
        $translation = $newsletter->getTranslation($locale);

        return [
            'subject' => $translation?->getSubject(),
            'preheader' => $translation?->getPreheader(),
            'content' => $translation?->getContent(),
        ];
    }

    public function saveTranslation(Newsletter $newsletter, string $locale, array $data): void
    {
        $this->assertDraft($newsletter);
        $newsletter->getOrCreateTranslation($locale)
            ->setSubject((string) $data['subject'])
            ->setPreheader($data['preheader'] ?? null)
            ->setContent((string) $data['content']);
        $this->newsletters->save($newsletter, true);
    }

    public function removeTranslation(Newsletter $newsletter, string $locale): void
    {
        $this->assertDraft($newsletter);

        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $newsletter->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $newsletter->removeTranslation($translation);
        $this->newsletters->save($newsletter, true);
    }

    public function delete(Newsletter $newsletter): void
    {
        if ($newsletter->isSending()) {
            throw new BadRequestException('newsletter.sending');
        }

        $this->newsletters->delete($newsletter, true);
    }

    private function assertDraft(Newsletter $newsletter): void
    {
        if (!$newsletter->isDraft()) {
            throw new BadRequestException('newsletter.locked');
        }
    }
}
