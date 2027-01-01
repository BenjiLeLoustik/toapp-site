<?php

declare(strict_types=1);

namespace App\Store;

use App\Entity\ShippingRate;
use App\Entity\ShippingZone;
use App\Helper\WeightHelper;
use App\Repository\ShippingZoneRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Wallet\TikoFormatter;

class ShippingZoneManager
{
    private const TIKO = 100;

    public function __construct(
        private ShippingZoneRepository $zones,
        private PositionSorter $sorter,
        private TikoFormatter $formatter,
    ) {
    }

    public function find(int $id): ShippingZone
    {
        return $this->zones->find($id) ?? throw new NotFoundException('store.zone_not_found');
    }

    public function create(array $data): array
    {
        return $this->update((new ShippingZone())->setPosition($this->sorter->next($this->zones)), $data);
    }

    public function data(ShippingZone $zone): array
    {
        $rates = [];

        foreach ($zone->getRates() as $rate) {
            $rates[] = ['maxWeight' => WeightHelper::toKilograms($rate->getMaxWeight()), 'price' => $rate->getPrice() / self::TIKO];
        }

        return [
            'name' => $zone->getName(),
            'countries' => $zone->getCountries(),
            'postalPrefixes' => implode(', ', $zone->getPostalPrefixes()),
            'excludedPrefixes' => implode(', ', $zone->getExcludedPrefixes()),
            'rates' => $rates,
            'freeFrom' => $zone->getFreeFrom() === null ? null : $zone->getFreeFrom() / self::TIKO,
            'delay' => $zone->getDelay(),
            'enabled' => $zone->isEnabled(),
        ];
    }

    public function update(ShippingZone $zone, array $data): array
    {
        $prices = [];

        foreach ((array) ($data['rates'] ?? []) as $row) {
            $weight = (int) WeightHelper::toGrams($row['maxWeight']);

            if (isset($prices[$weight])) {
                return ['rates' => 'admin.rate_duplicate'];
            }

            $prices[$weight] = $this->formatter->toMinor($row['price']);
        }

        ksort($prices);

        foreach (iterator_to_array($zone->getRates(), false) as $rate) {
            if (isset($prices[$rate->getMaxWeight()])) {
                $rate->setPrice($prices[$rate->getMaxWeight()]);
                unset($prices[$rate->getMaxWeight()]);
            } else {
                $zone->removeRate($rate);
            }
        }

        foreach ($prices as $weight => $price) {
            $zone->addRate((new ShippingRate())->setMaxWeight($weight)->setPrice($price));
        }

        $freeFrom = $data['freeFrom'] ?? null;
        $delay = trim((string) ($data['delay'] ?? ''));

        $this->zones->save(
            $zone
                ->setName((string) $data['name'])
                ->setCountries((array) $data['countries'])
                ->setPostalPrefixes($this->prefixes($data['postalPrefixes'] ?? null))
                ->setExcludedPrefixes($this->prefixes($data['excludedPrefixes'] ?? null))
                ->setFreeFrom($freeFrom === null || $freeFrom === '' ? null : $this->formatter->toMinor($freeFrom))
                ->setDelay($delay === '' ? null : $delay)
                ->setEnabled((bool) $data['enabled']),
            true,
        );

        return [];
    }

    public function delete(ShippingZone $zone): void
    {
        $this->zones->delete($zone, true);
    }

    private function prefixes(?string $value): array
    {
        $parts = preg_split('/[,;\n]+/', strtoupper((string) $value)) ?: [];

        return array_values(array_unique(array_filter(
            array_map(static fn (string $part): string => (string) preg_replace('/\s+/', '', $part), $parts),
            static fn (string $part): bool => $part !== '',
        )));
    }
}
