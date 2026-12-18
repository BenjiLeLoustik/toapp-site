<?php

declare(strict_types=1);

namespace App\Event\Search;

use App\Service\FormatContext;
use App\Website\WebsiteContext;
use NeoPHP\Component\Cookie\CookieManagerInterface;

class SearchRadius
{
    public const COOKIE = 'search_radius';

    private const RADII = [5, 10, 25, 50, 100];
    private const LIFETIME = 31536000;

    public function __construct(
        private WebsiteContext $website,
        private FormatContext $format,
        private CookieManagerInterface $cookies,
    ) {
    }

    public function values(): array
    {
        $radii = array_unique([...self::RADII, $this->website->searchRadius()]);
        sort($radii);

        return array_values($radii);
    }

    public function label(int $radius): string
    {
        $unit = $this->format->distanceUnit();

        return round($unit->fromKilometers((float) $radius)) . "\u{00A0}" . $unit->value;
    }

    public function find(mixed $value): ?int
    {
        $radius = is_numeric($value) ? (int) $value : null;

        return in_array($radius, $this->values(), true) ? $radius : null;
    }

    public function preferred(mixed $requested = null): int
    {
        $radius = $this->find($requested);

        if ($radius !== null) {
            $this->cookies->set(self::COOKIE, (string) $radius, ['lifetime' => self::LIFETIME]);

            return $radius;
        }

        return $this->find($this->cookies->get(self::COOKIE)) ?? $this->website->searchRadius();
    }
}
