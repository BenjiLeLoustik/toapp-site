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

    public const NEAR = 'near';

    public const OTHER = 'other';

    private const PER_PAGE = 28;

    private const PATTERN = [self::SPONSORED => 1, self::NEAR => 2, self::OTHER => 4];

    private const NEAR_LIMIT = 8;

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
        [$matches, $boosted] = $this->search->explore($data, $box);
        $sponsored = BoostRanking::promote($boosted, []);
        $located = $this->search->locality($data['locality'] ?? null) !== null;
        $radius = $this->radius($data);
        $groups = [self::SPONSORED => array_values($sponsored), self::NEAR => [], self::OTHER => []];

        foreach (array_diff_key($matches, $sponsored) as $match) {
            $near = $located ? $match['distance'] <= $radius : count($groups[self::NEAR]) < self::NEAR_LIMIT;
            $groups[$near ? self::NEAR : self::OTHER][] = $match;
        }

        if ($located) {
            usort($groups[self::OTHER], static fn (array $a, array $b): int => $a['distance'] <=> $b['distance']);
        }

        return $this->weave($groups);
    }

    private function weave(array $groups): array
    {
        $tiles = [];
        $offsets = array_fill_keys(array_keys(self::PATTERN), 0);
        $total = array_sum(array_map('count', $groups));

        while (count($tiles) < $total) {
            foreach (self::PATTERN as $type => $size) {
                foreach (array_slice($groups[$type], $offsets[$type], $size) as $match) {
                    $tiles[] = $match + ['tile' => $type];
                }

                $offsets[$type] += $size;
            }
        }

        return $tiles;
    }

    private function radius(array $data): float
    {
        return (float) ($data['radius'] ?? $this->website->searchRadius());
    }
}
