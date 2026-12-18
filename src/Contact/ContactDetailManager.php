<?php

declare(strict_types=1);

namespace App\Contact;

use App\Contact\Enum\ContactDetailType;
use App\Entity\ContactDetail;
use App\Repository\ContactDetailRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class ContactDetailManager
{
    public function __construct(
        private ContactDetailRepository $details,
        private ContactDetailValue $values,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): ContactDetail
    {
        return $this->details->find($id) ?? throw new NotFoundException('detail.not_found');
    }

    public function create(array $data): ContactDetail
    {
        $detail = (new ContactDetail())->setPosition($this->sorter->next($this->details));

        $this->applyTranslation($detail, $this->locales->source(), $data);
        $this->applySettings($detail, $data);
        $this->details->save($detail, true);

        return $detail;
    }

    public function defaults(): array
    {
        return ['type' => ContactDetailType::Phone->value, 'enabled' => true, ...$this->values->defaults()];
    }

    public function errors(array $data): array
    {
        return $this->values->errors($data);
    }

    public function settings(ContactDetail $detail): array
    {
        return [
            'type' => $detail->getType()->value,
            'icon' => $detail->getCustomIcon(),
            'enabled' => $detail->isEnabled(),
            ...$this->values->fields($detail),
        ];
    }

    public function updateSettings(ContactDetail $detail, array $data): void
    {
        $this->applySettings($detail, $data);
        $this->details->save($detail, true);
    }

    public function translation(ContactDetail $detail, string $locale): array
    {
        $translation = $detail->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
            'value' => $translation?->getValue(),
        ];
    }

    public function saveTranslation(ContactDetail $detail, string $locale, array $data): void
    {
        $this->applyTranslation($detail, $locale, $data);
        $this->details->save($detail, true);
    }

    public function removeTranslation(ContactDetail $detail, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $detail->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $detail->removeTranslation($translation);
        $this->details->save($detail, true);
    }

    public function setEnabled(ContactDetail $detail, bool $enabled): void
    {
        $this->details->save($detail->setEnabled($enabled), true);
    }

    public function delete(ContactDetail $detail): void
    {
        $this->details->delete($detail, true);
    }

    private function applyTranslation(ContactDetail $detail, string $locale, array $data): void
    {
        $value = $locale === $this->locales->source() || !$detail->getType()->isTranslatable() ? '' : trim((string) ($data['value'] ?? ''));

        if ($value !== '') {
            $this->assertValue($detail->getType(), $value);
        }

        $detail->getOrCreateTranslation($locale)
            ->setName((string) $data['name'])
            ->setValue($value);
    }

    private function applySettings(ContactDetail $detail, array $data): void
    {
        $type = ContactDetailType::from((string) $data['type']);
        $value = $this->values->text($type, $data);

        foreach ($detail->getTranslations() as $translation) {
            if ($translation->getValue() !== null && (!$type->isTranslatable() || !$type->accepts($translation->getValue()))) {
                $translation->setValue(null);
            }
        }

        $detail
            ->setType($type)
            ->setValue($value)
            ->setData($this->values->data($type, $data))
            ->setIcon($data['icon'] ?? null)
            ->setEnabled((bool) $data['enabled']);
    }

    private function assertValue(ContactDetailType $type, string $value): void
    {
        if (!$type->accepts($value)) {
            throw new BadRequestException('detail.invalid.' . $type->value);
        }
    }
}
