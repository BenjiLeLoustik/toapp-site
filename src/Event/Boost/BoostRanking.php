<?php

declare(strict_types=1);

namespace App\Event\Boost;

class BoostRanking
{
    public const LIMIT = 4;

    private const ROTATION = 'YmdH';

    public static function promote(array $boosted, array $items): array
    {
        $hour = date(self::ROTATION);

        uksort($boosted, static fn (string $a, string $b): int => crc32($a . $hour) <=> crc32($b . $hour));

        return array_slice($boosted, 0, self::LIMIT, true) + $items;
    }
}
