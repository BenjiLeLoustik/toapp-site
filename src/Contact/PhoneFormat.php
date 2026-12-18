<?php

declare(strict_types=1);

namespace App\Contact;

class PhoneFormat
{
    public const OTHER = 'other';

    private const COUNTRIES = [
        'FR' => ['dial' => '33', 'trunk' => '0', 'groups' => [2, 2, 2, 2, 2]],
        'BE' => ['dial' => '32', 'trunk' => '0', 'groups' => [4, 2, 2, 2], 'short' => [2, 3, 2, 2]],
        'CA' => ['dial' => '1', 'trunk' => '', 'groups' => [3, 3, 4]],
        'CH' => ['dial' => '41', 'trunk' => '0', 'groups' => [3, 3, 2, 2]],
        'CI' => ['dial' => '225', 'trunk' => '', 'groups' => [2, 2, 2, 2, 2]],
        'ES' => ['dial' => '34', 'trunk' => '', 'groups' => [3, 3, 3]],
        'GB' => ['dial' => '44', 'trunk' => '0', 'groups' => [5, 6]],
        'IT' => ['dial' => '39', 'trunk' => '', 'groups' => [3, 3, 4], 'short' => [3, 3, 3]],
        'MA' => ['dial' => '212', 'trunk' => '0', 'groups' => [2, 2, 2, 2, 2]],
        'NL' => ['dial' => '31', 'trunk' => '0', 'groups' => [2, 2, 2, 2, 2]],
        'PT' => ['dial' => '351', 'trunk' => '', 'groups' => [3, 3, 3]],
        'SN' => ['dial' => '221', 'trunk' => '', 'groups' => [2, 3, 2, 2]],
        'TN' => ['dial' => '216', 'trunk' => '', 'groups' => [2, 3, 3]],
        'US' => ['dial' => '1', 'trunk' => '', 'groups' => [3, 3, 4]],
    ];

    public static function countries(): array
    {
        return self::COUNTRIES;
    }

    public static function digits(string $number): string
    {
        return (string) preg_replace('/\D/', '', $number);
    }

    public static function accepts(string $country, string $number): bool
    {
        $format = self::COUNTRIES[$country] ?? null;
        $digits = self::digits($number);

        return $format !== null
            && self::groups($format, $digits) !== null
            && ($format['trunk'] === '' || str_starts_with($digits, $format['trunk']));
    }

    public static function national(string $country, string $number): string
    {
        $digits = self::digits($number);
        $parts = [];

        foreach (self::groups(self::COUNTRIES[$country], $digits) ?? [strlen($digits)] as $length) {
            $parts[] = substr($digits, 0, $length);
            $digits = substr($digits, $length);
        }

        return implode(' ', $parts);
    }

    public static function international(string $country, string $number): string
    {
        $format = self::COUNTRIES[$country];

        return '+' . $format['dial'] . ' ' . substr(self::national($country, $number), strlen($format['trunk']));
    }

    private static function groups(array $format, string $digits): ?array
    {
        foreach (['groups', 'short'] as $key) {
            if (isset($format[$key]) && array_sum($format[$key]) === strlen($digits)) {
                return $format[$key];
            }
        }

        return null;
    }
}
