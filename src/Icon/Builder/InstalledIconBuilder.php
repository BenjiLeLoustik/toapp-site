<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Repository\WebsiteIconPackItemRepository;

class InstalledIconBuilder extends AbstractSvgIconBuilder
{
    private array $icons = [];

    public function __construct(
        private string $pack,
        private WebsiteIconPackItemRepository $items,
    ) {
    }

    public function pack(): string
    {
        return $this->pack;
    }

    public function build(string $name, array $attributes = []): ?string
    {
        if (!array_key_exists($name, $this->icons)) {
            $this->icons[$name] = $this->items->svgs($this->pack, [$name])[$name] ?? null;
        }

        return $this->icons[$name] === null ? null : $this->markup($this->icons[$name], $attributes);
    }

    public function search(array $words, int $limit): array
    {
        $names = $this->rank($this->items->names($this->pack, $words), $words);
        $page = array_slice($names, 0, $limit);
        $svgs = $this->items->svgs($this->pack, $page);
        $icons = [];

        foreach ($page as $name) {
            if (isset($svgs[$name])) {
                $icons[] = $this->entry($name, ucfirst(str_replace('-', ' ', $name)), $svgs[$name]);
            }
        }

        return ['total' => count($names), 'icons' => $icons];
    }

    private function rank(array $names, array $words): array
    {
        if ($words === []) {
            return $names;
        }

        $ranks = [];

        foreach ($names as $name) {
            $rank = max(array_map(fn (array $terms): int => $this->score($name, $terms), $words));

            if ($rank < PHP_INT_MAX) {
                $ranks[$name] = [$rank, strlen($name), $name];
            }
        }

        asort($ranks);

        return array_map(strval(...), array_keys($ranks));
    }

    private function score(string $name, array $terms): int
    {
        $parts = explode('-', $name);
        $score = PHP_INT_MAX;

        foreach (array_values($terms) as $index => $term) {
            $typed = $index === 0;
            $score = min($score, match (true) {
                $name === $term => $typed ? 0 : 1,
                in_array($term, $parts, true) => $typed ? 1 : 2,
                $typed => 3,
                default => PHP_INT_MAX,
            });

            if ($typed && !str_contains($name, $term)) {
                $score = PHP_INT_MAX;
            }
        }

        return $score;
    }
}
