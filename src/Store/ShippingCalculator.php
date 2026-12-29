<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\ShippingAddress;
use App\Entity\ShippingZone;
use App\Helper\GeoHelper;
use App\Repository\ShippingZoneRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use Collator;

class ShippingCalculator
{
    public function __construct(
        private ShippingZoneRepository $zones,
        private FormatContext $format,
    ) {
    }

    public function countries(): array
    {
        $locale = $this->format->locale();
        $countries = [];

        foreach ($this->zones->findEnabled() as $zone) {
            foreach ($zone->getCountries() as $code) {
                $countries[GeoHelper::countryName($code, $locale)] = $code;
            }
        }

        $collator = new Collator($locale);
        uksort($countries, static fn (string $a, string $b): int => (int) $collator->compare($a, $b));

        return $countries;
    }

    public function quote(ShippingAddress $address, int $weight, int $amount): array
    {
        $zone = $this->zone($address);
        $rate = $zone->rateFor($weight) ?? throw new BadRequestException('store.too_heavy', [
            'weight' => round($weight / 1000, 2),
            'max' => round($zone->getMaxWeight() / 1000, 2),
        ]);
        $free = $zone->getFreeFrom() !== null && $amount >= $zone->getFreeFrom();

        return [
            'zone' => $zone,
            'price' => $free ? 0 : $rate->getPrice(),
            'free' => $free,
            'missing' => $free || $zone->getFreeFrom() === null || $rate->getPrice() === 0 ? 0 : $zone->getFreeFrom() - $amount,
        ];
    }

    private function zone(ShippingAddress $address): ShippingZone
    {
        foreach ($this->zones->findEnabled() as $zone) {
            if ($zone->covers($address->getCountryCode(), $address->getPostalCode())) {
                return $zone;
            }
        }

        throw new BadRequestException('store.zone_unavailable');
    }
}
