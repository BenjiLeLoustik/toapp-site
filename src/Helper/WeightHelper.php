<?php

declare(strict_types=1);

namespace App\Helper;

class WeightHelper
{
    private const GRAMS = 1000;

    private function __construct()
    {
    }

    public static function toGrams(mixed $kilograms): ?int
    {
        return $kilograms === null || $kilograms === '' ? null : (int) round((float) $kilograms * self::GRAMS);
    }

    public static function toKilograms(?int $grams): ?float
    {
        return $grams === null ? null : $grams / self::GRAMS;
    }
}
