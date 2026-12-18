<?php

declare(strict_types=1);

namespace App\Helper;

use NumberFormatter;

class NumberHelper
{
    private const UNITS = [
        1_000_000_000 => 'Md',
        1_000_000 => 'M',
        1_000 => 'k',
    ];

    private const THRESHOLD = 1000;

    private const DECIMAL_LIMIT = 100;

    private static array $separators = [];

    public static function compact(int|float|string|null $value, string $locale = 'fr'): string
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return (string) $value;
        }

        $number = $value + 0;
        $absolute = abs($number);

        if ($absolute < self::THRESHOLD) {
            return self::plain($number, $locale);
        }

        $sign = $number < 0 ? '-' : '';
        $divisors = array_keys(self::UNITS);

        foreach ($divisors as $index => $divisor) {
            if ($absolute < $divisor) {
                continue;
            }

            $scaled = $absolute / $divisor;
            $rounded = $scaled < self::DECIMAL_LIMIT ? floor($scaled * 10) / 10 : floor($scaled);

            if ($rounded >= self::THRESHOLD && $index > 0) {
                $divisor = $divisors[$index - 1];
                $rounded = floor($absolute / $divisor * 10) / 10;
            }

            return $sign . self::decimal($rounded, $locale) . self::UNITS[$divisor];
        }

        return self::plain($number, $locale);
    }

    private static function plain(int|float $number, string $locale): string
    {
        return is_int($number) || floor($number) === (float) $number
            ? (string) (int) $number
            : self::decimal(round($number, 2), $locale);
    }

    private static function decimal(float $number, string $locale): string
    {
        $text = rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');

        return str_replace('.', self::separator($locale), $text);
    }

    private static function separator(string $locale): string
    {
        return self::$separators[$locale] ??= (string) (new NumberFormatter($locale, NumberFormatter::DECIMAL))
            ->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);
    }
}
