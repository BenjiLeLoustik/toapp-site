<?php

declare(strict_types=1);

namespace App\User;

use App\Entity\Locality;
use App\Entity\User;
use App\Repository\LocalityRepository;
use App\Service\FormatContext;
use App\Website\WebsiteContext;

class UserLocation
{
    public function __construct(
        private LocalityRepository $localities,
        private WebsiteContext $website,
        private FormatContext $format,
    ) {
    }

    public function countries(): array
    {
        $choices = [];

        foreach ($this->website->countries() as $country) {
            $choices[$country->getName($this->format->locale())] = $country->getCode();
        }

        return $choices;
    }

    public function data(User $user): array
    {
        $location = $user->getLocation();
        $country = $user->getCountryCode() ?? ($location === null ? null : $this->website->defaultCountry()?->getCode());

        if ($country === null || $this->website->findCountry($country) === null) {
            return ['countryCode' => null, 'locality' => null];
        }

        $locality = $location === null ? null : $this->localities->findNearest($country, $location, null, null);

        return [
            'countryCode' => $country,
            'locality' => $locality === null ? null : (string) $locality->getId(),
        ];
    }

    public function find(mixed $id): ?Locality
    {
        $locality = is_numeric($id) ? $this->localities->find((int) $id) : null;

        return $locality !== null && $this->website->findCountry($locality->getCountryCode()) !== null ? $locality : null;
    }

    public function apply(User $user, array $data): void
    {
        $locality = $this->find($data['locality'] ?? null);
        $country = $this->website->findCountry((string) ($data['countryCode'] ?? ''));

        $user
            ->setCountryCode($locality?->getCountryCode() ?? $country?->getCode())
            ->setLocation($locality?->getName());
    }
}
