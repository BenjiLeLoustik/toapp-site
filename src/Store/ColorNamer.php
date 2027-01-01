<?php

declare(strict_types=1);

namespace App\Store;

use App\Shared\Translation\ContentLocales;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ColorNamer
{
    private const PATTERN = '/^#?(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD';

    private const HUE_WEIGHT = 3;

    private const PALETTE = [
        'black' => '#111111',
        'dark_grey' => '#4A4A4A',
        'grey' => '#808080',
        'light_grey' => '#C8C8C8',
        'white' => '#FFFFFF',
        'beige' => '#E8D9BE',
        'brown' => '#6B4226',
        'burgundy' => '#6D1A36',
        'red' => '#D7263D',
        'coral' => '#FF7F66',
        'orange' => '#F58220',
        'mustard' => '#C9981C',
        'yellow' => '#F9D423',
        'khaki' => '#7A7B4B',
        'light_green' => '#A5D88F',
        'green' => '#2E9E4F',
        'dark_green' => '#1F4D36',
        'turquoise' => '#2BC4B6',
        'sky' => '#7CC4F0',
        'blue' => '#2563C9',
        'navy' => '#1B2A4E',
        'purple' => '#7B3FB5',
        'lilac' => '#C3A6E0',
        'fuchsia' => '#D9278F',
        'pink' => '#F59AC0',
    ];

    public function __construct(
        private TranslationManagerInterface $translator,
        private ContentLocales $locales,
    ) {
    }

    public static function normalize(?string $hex): ?string
    {
        $hex = trim((string) $hex);

        if (preg_match(self::PATTERN, $hex) !== 1) {
            return null;
        }

        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return '#' . strtoupper($hex);
    }

    public function name(string $hex, array $taken = []): string
    {
        $color = $this->coordinates($hex);
        $distances = array_map(function (string $reference) use ($color): float {
            return array_sum(array_map(static fn (float $a, float $b): float => ($a - $b) ** 2, $color, $this->coordinates($reference)));
        }, self::PALETTE);
        asort($distances);
        $base = $this->translator->translate('store.colors.' . array_key_first($distances), [], 'messages', $this->locales->source());
        $name = $base;

        for ($number = 2; in_array($name, $taken, true); ++$number) {
            $name = $base . ' ' . $number;
        }

        return $name;
    }

    private function coordinates(string $hex): array
    {
        [$red, $green, $blue] = array_map(static function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));
        $long = (0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue) ** (1 / 3);
        $medium = (0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue) ** (1 / 3);
        $short = (0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue) ** (1 / 3);

        return [
            0.2104542553 * $long + 0.7936177850 * $medium - 0.0040720468 * $short,
            self::HUE_WEIGHT * (1.9779984951 * $long - 2.4285922050 * $medium + 0.4505937099 * $short),
            self::HUE_WEIGHT * (0.0259040371 * $long + 0.7827717662 * $medium - 0.8086757660 * $short),
        ];
    }
}
