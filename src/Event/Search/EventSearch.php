<?php

declare(strict_types=1);

namespace App\Event\Search;

use App\Entity\Category;
use App\Entity\Locality;
use App\Event\Boost\BoostRanking;
use App\Event\EventPeriod;
use App\Helper\GeoHelper;
use App\Helper\MoneyHelper;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Repository\LocalityRepository;
use App\Service\FormatContext;
use App\Shared\Pagination\Page;
use App\Website\CurrencyConverter;
use App\Website\Period\PeriodSlot;
use App\Website\WebsiteContext;

class EventSearch
{
    public const PER_PAGE = 12;

    private const DEFAULT_DECIMALS = 2;

    public function __construct(
        private EventRepository $events,
        private CategoryRepository $categories,
        private LocalityRepository $localities,
        private EventPeriod $period,
        private CurrencyConverter $converter,
        private WebsiteContext $website,
        private FormatContext $format,
    ) {
    }

    public function locality(mixed $id): ?Locality
    {
        return is_numeric($id) ? $this->localities->find((int) $id) : null;
    }

    public function search(array $data, int $page): Page
    {
        $matches = $this->matches($data, $this->period->current());
        $total = count($matches);
        $count = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $count);

        return new Page(
            $this->load(array_slice($matches, ($page - 1) * self::PER_PAGE, self::PER_PAGE)),
            $page,
            $count,
            $total,
        );
    }

    public function nearby(array $data, int $limit, bool $anyPeriod = false): array
    {
        return $this->load(array_slice($this->matches($data, $anyPeriod ? null : $this->period->current()), 0, $limit));
    }

    public function explore(array $data, ?array $box = null): array
    {
        return $this->collect($data, $this->period->current(), $box, null);
    }

    public function existsElsewhere(array $data): bool
    {
        return $this->matches($data, $this->period->other()) !== [];
    }

    public function load(array $matches): array
    {
        if ($matches === []) {
            return [];
        }

        $events = [];

        foreach ($this->events->findForCards(array_column($matches, 'id')) as $event) {
            $events[$event->getId()] = $event;
        }

        return array_map(static fn (array $match): array => [
            'event' => $events[$match['id']],
            'distance' => $match['distance'],
        ], array_values(array_filter($matches, static fn (array $match): bool => isset($events[$match['id']]))));
    }

    private function matches(array $data, ?PeriodSlot $slot): array
    {
        $locality = $this->locality($data['locality'] ?? null);
        $radius = (float) ($data['radius'] ?? $this->website->searchRadius());
        $box = $locality === null ? null : GeoHelper::boundingBox($locality->getLatitude(), $locality->getLongitude(), $radius);
        [$matches, $boosted] = $this->collect($data, $slot, $box, $radius);

        return array_values(BoostRanking::promote($boosted, $matches));
    }

    private function collect(array $data, ?PeriodSlot $slot, ?array $box, ?float $radius): array
    {
        $locality = $this->locality($data['locality'] ?? null);
        $price = EventPrice::tryFrom((string) ($data['price'] ?? ''));
        $range = EventDate::tryFrom((string) ($data['date'] ?? ''))?->range($this->format->timezone());

        $rows = $this->events->findSearchRows(
            trim((string) ($data['q'] ?? '')),
            $this->category($data['category'] ?? null),
            $range,
            $box,
            $slot,
            $locality === null && isset($data['country']) ? strtoupper((string) $data['country']) : null,
        );
        $matches = [];
        $boosted = [];

        foreach ($rows as $row) {
            $key = $row['series'] === null ? 'e' . $row['id'] : 's' . $row['series'];

            if (isset($matches[$key]) && ((int) $row['boosted'] === 0 || isset($boosted[$key]))) {
                continue;
            }

            $distance = $locality === null ? null : GeoHelper::distance(
                $locality->getLatitude(),
                $locality->getLongitude(),
                (float) $row['latitude'],
                (float) $row['longitude'],
            );

            if (($distance !== null && $radius !== null && $distance > $radius) || ($price !== null && !$price->accepts($this->price($row)))) {
                continue;
            }

            $match = [
                'id' => (int) $row['id'],
                'distance' => $distance,
                'latitude' => (float) $row['latitude'],
                'longitude' => (float) $row['longitude'],
            ];
            $matches[$key] ??= $match;

            if ((int) $row['boosted'] === 1) {
                $boosted[$key] = $match;
            }
        }

        return [$matches, $boosted];
    }

    public function price(array $row): float
    {
        $amount = (int) $row['price'];
        $currency = (string) $row['currency'];
        $converted = $this->converter->approximate($amount, $currency);

        if ($converted !== null) {
            $amount = $converted['amount'];
            $currency = $converted['currency'];
        }

        return (float) MoneyHelper::fromMinor($amount, $this->website->findCurrency($currency)?->getDecimals() ?? self::DEFAULT_DECIMALS);
    }

    private function category(mixed $id): ?Category
    {
        return is_numeric($id) ? $this->categories->findOneBy(['id' => (int) $id, 'enabled' => true]) : null;
    }
}
