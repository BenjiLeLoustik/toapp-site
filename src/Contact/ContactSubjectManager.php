<?php

declare(strict_types=1);

namespace App\Contact;

use App\Entity\ContactSubject;
use App\Repository\ContactMessageRepository;
use App\Repository\ContactSubjectRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class ContactSubjectManager
{
    public function __construct(
        private ContactSubjectRepository $subjects,
        private ContactMessageRepository $messages,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): ContactSubject
    {
        return $this->subjects->find($id) ?? throw new NotFoundException('subject.not_found');
    }

    public function create(array $data): ContactSubject
    {
        $subject = (new ContactSubject())->setPosition($this->sorter->next($this->subjects));

        $this->applyTranslation($subject, $this->locales->source(), $data);
        $this->applySettings($subject, $data);
        $this->subjects->save($subject, true);

        return $subject;
    }

    public function settings(ContactSubject $subject): array
    {
        return [
            'icon' => $subject->getIcon(),
            'needsDetail' => $subject->isNeedsDetail(),
            'enabled' => $subject->isEnabled(),
        ];
    }

    public function updateSettings(ContactSubject $subject, array $data): void
    {
        $this->applySettings($subject, $data);
        $this->subjects->save($subject, true);
    }

    public function translation(ContactSubject $subject, string $locale): array
    {
        $translation = $subject->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
        ];
    }

    public function saveTranslation(ContactSubject $subject, string $locale, array $data): void
    {
        $this->applyTranslation($subject, $locale, $data);
        $this->subjects->save($subject, true);
    }

    public function removeTranslation(ContactSubject $subject, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $subject->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $subject->removeTranslation($translation);
        $this->subjects->save($subject, true);
    }

    public function setEnabled(ContactSubject $subject, bool $enabled): void
    {
        $this->subjects->save($subject->setEnabled($enabled), true);
    }

    public function delete(ContactSubject $subject): void
    {
        if ($this->messages->count(['subject' => $subject]) > 0) {
            throw new BadRequestException('subject.in_use');
        }

        $this->subjects->delete($subject, true);
    }

    private function applyTranslation(ContactSubject $subject, string $locale, array $data): void
    {
        $subject->getOrCreateTranslation($locale)
            ->setName((string) $data['name']);
    }

    private function applySettings(ContactSubject $subject, array $data): void
    {
        $subject
            ->setIcon((string) $data['icon'])
            ->setNeedsDetail((bool) $data['needsDetail'])
            ->setEnabled((bool) $data['enabled']);
    }
}
