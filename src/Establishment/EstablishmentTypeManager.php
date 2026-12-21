<?php

declare(strict_types=1);

namespace App\Establishment;

use App\Entity\EstablishmentType;
use App\Repository\EstablishmentRepository;
use App\Repository\EstablishmentTypeRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class EstablishmentTypeManager
{
    public function __construct(
        private EstablishmentTypeRepository $types,
        private EstablishmentRepository $establishments,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): EstablishmentType
    {
        return $this->types->find($id) ?? throw new NotFoundException('establishment_type.not_found');
    }

    public function create(array $data): EstablishmentType
    {
        $type = (new EstablishmentType())->setPosition($this->sorter->next($this->types));

        $this->applyTranslation($type, $this->locales->source(), $data);
        $this->applySettings($type, $data);
        $this->types->save($type, true);

        return $type;
    }

    public function settings(EstablishmentType $type): array
    {
        return [
            'icon' => $type->getIcon(),
            'enabled' => $type->isEnabled(),
        ];
    }

    public function updateSettings(EstablishmentType $type, array $data): void
    {
        $this->applySettings($type, $data);
        $this->types->save($type, true);
    }

    public function translation(EstablishmentType $type, string $locale): array
    {
        return [
            'name' => $type->getTranslation($locale)?->getName(),
        ];
    }

    public function saveTranslation(EstablishmentType $type, string $locale, array $data): void
    {
        $this->applyTranslation($type, $locale, $data);
        $this->types->save($type, true);
    }

    public function removeTranslation(EstablishmentType $type, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $type->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $type->removeTranslation($translation);
        $this->types->save($type, true);
    }

    public function delete(EstablishmentType $type): void
    {
        if ($this->establishments->count(['type' => $type]) > 0) {
            throw new BadRequestException('establishment_type.in_use');
        }

        $this->types->delete($type, true);
    }

    private function applyTranslation(EstablishmentType $type, string $locale, array $data): void
    {
        $type->getOrCreateTranslation($locale)->setName((string) $data['name']);
    }

    private function applySettings(EstablishmentType $type, array $data): void
    {
        $type
            ->setIcon((string) $data['icon'])
            ->setEnabled((bool) $data['enabled']);
    }
}
