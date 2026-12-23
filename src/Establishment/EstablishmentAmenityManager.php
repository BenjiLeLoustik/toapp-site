<?php

declare(strict_types=1);

namespace App\Establishment;

use App\Entity\EstablishmentAmenity;
use App\Repository\EstablishmentAmenityRepository;
use App\Repository\EstablishmentRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;

class EstablishmentAmenityManager
{
    public function __construct(
        private EstablishmentAmenityRepository $amenities,
        private EstablishmentRepository $establishments,
        private ContentLocales $locales,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): EstablishmentAmenity
    {
        return $this->amenities->find($id) ?? throw new NotFoundException('establishment_amenity.not_found');
    }

    public function create(array $data): EstablishmentAmenity
    {
        $amenity = (new EstablishmentAmenity())->setPosition($this->sorter->next($this->amenities));

        $this->applyTranslation($amenity, $this->locales->source(), $data);
        $this->applySettings($amenity, $data);
        $this->amenities->save($amenity, true);

        return $amenity;
    }

    public function settings(EstablishmentAmenity $amenity): array
    {
        return [
            'icon' => $amenity->getIcon(),
            'enabled' => $amenity->isEnabled(),
        ];
    }

    public function updateSettings(EstablishmentAmenity $amenity, array $data): void
    {
        $this->applySettings($amenity, $data);
        $this->amenities->save($amenity, true);
    }

    public function translation(EstablishmentAmenity $amenity, string $locale): array
    {
        return [
            'name' => $amenity->getTranslation($locale)?->getName(),
        ];
    }

    public function saveTranslation(EstablishmentAmenity $amenity, string $locale, array $data): void
    {
        $this->applyTranslation($amenity, $locale, $data);
        $this->amenities->save($amenity, true);
    }

    public function removeTranslation(EstablishmentAmenity $amenity, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $amenity->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $amenity->removeTranslation($translation);
        $this->amenities->save($amenity, true);
    }

    public function delete(EstablishmentAmenity $amenity): void
    {
        if ($this->establishments->countForAmenity($amenity) > 0) {
            throw new BadRequestException('establishment_amenity.in_use');
        }

        $this->amenities->delete($amenity, true);
    }

    private function applyTranslation(EstablishmentAmenity $amenity, string $locale, array $data): void
    {
        $amenity->getOrCreateTranslation($locale)->setName((string) $data['name']);
    }

    private function applySettings(EstablishmentAmenity $amenity, array $data): void
    {
        $amenity
            ->setIcon((string) $data['icon'])
            ->setEnabled((bool) $data['enabled']);
    }
}
