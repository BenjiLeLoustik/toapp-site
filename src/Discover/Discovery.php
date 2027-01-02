<?php

declare(strict_types=1);

namespace App\Discover;

use App\Event\Boost\BoostRanking;
use App\Event\Search\EventSearch;
use App\Helper\GeoHelper;
use App\Shared\Pagination\Page;
use App\Website\WebsiteContext;

class Discovery
{
    public const SPONSORED = 'sponsored';

    public const LARGE = 'large';

    public const OTHER = 'other';

    private const PER_PAGE = 28;

    private const DEFAULT_BOUNDS = [[41.3, -5.2], [51.2, 9.6]];

    public function __construct(
        private EventSearch $search,
        private WebsiteContext $website,
    ) {
    }

    public function results(array $data, int $page, ?array $box = null): Page
    {
        $tiles = $this->tiles($data, $box);
        $total = count($tiles);
        $count = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $count);
        $visible = array_slice($tiles, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $types = array_column($visible, 'tile', 'id');

        return new Page(
            array_map(
                static fn (array $item): array => $item + ['tile' => $types[$item['event']->getId()]],
                $this->search->load($visible),
            ),
            $page,
            $count,
            $total,
        );
    }

    public function spot(array $data, array $box, int $limit): array
    {
        [$matches] = $this->search->explore($data, $box);

        return [
            'items' => $this->search->load(array_slice(array_values($matches), 0, $limit)),
            'total' => count($matches),
        ];
    }

    public function bounds(array $data): array
    {
        $locality = $this->search->locality($data['locality'] ?? null);

        if ($locality !== null) {
            $box = GeoHelper::boundingBox($locality->getLatitude(), $locality->getLongitude(), $this->radius($data));

            return [[$box['minLatitude'], $box['minLongitude']], [$box['maxLatitude'], $box['maxLongitude']]];
        }

        [$matches] = $this->search->explore($data);

        if ($matches === []) {
            return self::DEFAULT_BOUNDS;
        }

        $latitudes = array_column($matches, 'latitude');
        $longitudes = array_column($matches, 'longitude');

        return [[min($latitudes), min($longitudes)], [max($latitudes), max($longitudes)]];
    }

    private function tiles(array $data, ?array $box): array
    {
        [$matches, $boosted, $highlighted] = $box === null ? $this->search->around($data) : $this->search->explore($data, $box);
        $sponsored = BoostRanking::promote($boosted, []);
        $large = array_diff_key($boosted + $highlighted, $sponsored);
        $large = array_replace(array_intersect_key($matches, $large), $large);

        return $this->arrange([
            self::SPONSORED => $sponsored,
            self::LARGE => $this->nearest($large),
            self::OTHER => $this->nearest(array_diff_key($matches, $sponsored, $large)),
        ]);
    }

    private function nearest(array $matches): array
    {
        usort($matches, static fn (array $a, array $b): int => $a['distance'] <=> $b['distance']);

        return $matches;
    }

    private function arrange(array $groups): array
    {
        $tiles = [];

        foreach ($groups as $type => $matches) {
            foreach ($matches as $match) {
                $tiles[] = $match + ['tile' => $type];
            }
        }

        return $tiles;
    }

    private function radius(array $data): float
    {
        return (float) ($data['radius'] ?? $this->website->searchRadius());
    }
}
