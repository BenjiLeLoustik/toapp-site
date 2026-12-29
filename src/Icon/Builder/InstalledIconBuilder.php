<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Icon\IconCache;
use App\Repository\WebsiteIconPackItemRepository;
use Throwable;

class InstalledIconBuilder extends AbstractSvgIconBuilder
{
    private const SUGGESTIONS = [
        'music', 'microphone', 'mic', 'headphones', 'guitar', 'piano', 'party-popper', 'confetti', 'martini', 'wine',
        'beer', 'coffee', 'utensils', 'pizza', 'cake', 'theater', 'drama', 'clapperboard', 'film', 'camera',
        'palette', 'brush', 'book-open', 'graduation-cap', 'briefcase', 'handshake', 'users', 'heart', 'baby',
        'trophy', 'volleyball', 'dumbbell', 'bike', 'mountain', 'tent', 'tree', 'trees', 'flower', 'sun',
        'waves', 'ship', 'gamepad-2', 'dices', 'puzzle', 'shopping-bag', 'store', 'sparkles', 'star', 'tag',
        'facebook', 'instagram', 'tiktok', 'youtube', 'x', 'whatsapp', 'discord', 'spotify',
    ];

    private ?array $icons = null;

    private bool $available = true;

    public function __construct(
        private string $pack,
        private WebsiteIconPackItemRepository $items,
        private IconCache $cache,
    ) {
    }

    public function pack(): string
    {
        return $this->pack;
    }

    public function build(string $name, array $attributes = []): ?string
    {
        $this->icons ??= $this->cache->load($this->pack);

        if (!array_key_exists($name, $this->icons)) {
            $this->icons[$name] = $this->find($name);
        }

        return $this->icons[$name] === null ? null : $this->markup($this->icons[$name], $attributes, $name);
    }

    private function find(string $name): ?string
    {
        if (!$this->available) {
            return null;
        }

        try {
            $svg = $this->items->svgs($this->pack, [$name])[$name] ?? null;

            if ($svg === null) {
                $this->available = $this->items->hasPack($this->pack);
            } else {
                $this->cache->add($this->pack, $name, $svg);
            }

            return $svg;
        } catch (Throwable) {
            $this->available = false;

            return null;
        }
    }

    public function search(array $words, int $limit): array
    {
        $names = $this->rank($this->items->names($this->pack, $words), $words);
        $page = array_slice($names, 0, $limit);
        $svgs = $this->items->svgs($this->pack, $page);
        $icons = [];
        $drawings = [];

        foreach ($page as $name) {
            if (isset($svgs[$name]) && !isset($drawings[$svgs[$name]])) {
                $drawings[$svgs[$name]] = true;
                $icons[] = $this->entry($name, ucfirst(str_replace('-', ' ', $name)), $svgs[$name]);
            }
        }

        return ['total' => count($names), 'icons' => $icons];
    }

    private function rank(array $names, array $words): array
    {
        if ($words === []) {
            return array_values(array_unique([...array_intersect(self::SUGGESTIONS, $names), ...$names]));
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
