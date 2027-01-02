<?php

declare(strict_types=1);

namespace App\Discover;

use App\Event\Search\EventSearch;
use App\Icon\IconRenderer;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use NeoPHP\Package\Image\ImageManagerInterface;

class EventPins
{
    private const TILE = 256;

    private const CELL = 72;

    private const LIMIT = 250;

    private const CANDIDATES = 5;

    private const LINKED = 40;

    private const MAX_LATITUDE = 85.0;

    private const PRECISION = 0.00001;

    private const DEFAULT_ICON = 'calendar';

    public function __construct(
        private EventSearch $search,
        private EventRepository $events,
        private CategoryRepository $categories,
        private ImageManagerInterface $images,
        private IconRenderer $icons,
    ) {
    }

    public function find(array $data, array $box, int $zoom): array
    {
        [$matches, $boosted, $highlighted] = $this->search->explore($data, $box);
        $cells = $this->group($boosted + $highlighted + $matches, $zoom);
        usort($cells, static fn (array $a, array $b): int => count($b['ids']) <=> count($a['ids']));
        $cells = array_slice($cells, 0, self::LIMIT);
        $candidates = array_map(static fn (array $cell): array => array_slice($cell['ids'], 0, self::CANDIDATES), $cells);
        $rows = $this->events->findPins(array_merge(...$candidates));
        $icons = [];

        foreach ($this->categories->findEnabled() as $category) {
            $icons[$category->getId()] = $category->getIcon();
        }

        return array_map(fn (array $cell, array $ids): array => $this->pin($cell, $ids, $rows, $icons), $cells, $candidates);
    }

    public static function widen(array $box): array
    {
        return [
            'minLatitude' => $box['minLatitude'] - self::PRECISION,
            'maxLatitude' => $box['maxLatitude'] + self::PRECISION,
            'minLongitude' => $box['minLongitude'] - self::PRECISION,
            'maxLongitude' => $box['maxLongitude'] + self::PRECISION,
        ];
    }

    private function group(array $matches, int $zoom): array
    {
        $cells = [];

        foreach ($matches as $match) {
            [$x, $y] = $this->project($match['latitude'], $match['longitude'], $zoom);
            $key = (int) floor($x / self::CELL) . ':' . (int) floor($y / self::CELL);
            $cells[$key] ??= ['ids' => [], 'latitudes' => [], 'longitudes' => []];
            $cells[$key]['ids'][] = $match['id'];
            $cells[$key]['latitudes'][] = $match['latitude'];
            $cells[$key]['longitudes'][] = $match['longitude'];
        }

        return array_values($cells);
    }

    private function pin(array $cell, array $candidates, array $rows, array $icons): array
    {
        $bounds = [
            [min($cell['latitudes']), min($cell['longitudes'])],
            [max($cell['latitudes']), max($cell['longitudes'])],
        ];
        $known = array_values(array_intersect_key($rows, array_flip($candidates)));
        $covered = array_values(array_filter($known, static fn (array $row): bool => (string) $row['cover'] !== ''));
        $row = $covered[0] ?? $known[0] ?? null;
        $count = count($cell['ids']);
        $cover = (string) ($row['cover'] ?? '');

        return [
            'latitude' => array_sum($cell['latitudes']) / $count,
            'longitude' => array_sum($cell['longitudes']) / $count,
            'count' => $count,
            'spot' => $bounds[1][0] - $bounds[0][0] < self::PRECISION && $bounds[1][1] - $bounds[0][1] < self::PRECISION,
            'bounds' => $bounds,
            'ids' => array_slice($cell['ids'], 0, self::LINKED),
            'title' => (string) ($row['title'] ?? ''),
            'image' => $cover === '' ? null : $this->images->url($cover, 'thumbnail'),
            'icon' => $cover === '' ? $this->icons->render($icons[(int) ($row['category'] ?? 0)] ?? self::DEFAULT_ICON) : null,
        ];
    }

    private function project(float $latitude, float $longitude, int $zoom): array
    {
        $size = self::TILE * 2 ** $zoom;
        $sine = sin(deg2rad(max(-self::MAX_LATITUDE, min(self::MAX_LATITUDE, $latitude))));

        return [
            ($longitude + 180) / 360 * $size,
            (0.5 - log((1 + $sine) / (1 - $sine)) / (4 * M_PI)) * $size,
        ];
    }
}
