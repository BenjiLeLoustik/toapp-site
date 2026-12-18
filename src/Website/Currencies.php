<?php

declare(strict_types=1);

namespace App\Website;

use App\Helper\StringHelper;
use Locale;
use NumberFormatter;
use ResourceBundle;

class Currencies
{
    private const ISO_PATTERN = '/^[A-Z]{3}$/';

    private function __construct()
    {
    }

    public static function name(string $code, ?string $locale = null): string
    {
        $data = self::data($locale)[$code][1] ?? null;

        return is_string($data) ? StringHelper::ucfirst($data) : $code;
    }

    public static function symbol(string $code, ?string $locale = null): string
    {
        $symbol = self::data($locale)[$code][0] ?? null;

        return is_string($symbol) ? $symbol : $code;
    }

    public static function icon(string $code, ?string $locale = null): string
    {
        $narrow = ResourceBundle::create('root', 'ICUDATA-curr')?->get('Currencies%narrow')?->get($code);

        return is_string($narrow) ? $narrow : self::symbol($code, $locale);
    }

    public static function decimals(string $code): int
    {
        if (preg_match(self::ISO_PATTERN, $code) !== 1) {
            return 2;
        }

        $formatter = new NumberFormatter('en@currency=' . $code, NumberFormatter::CURRENCY);

        return (int) $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS);
    }

    private static function data(?string $locale): array
    {
        static $cache = [];

        $locale = (string) Locale::getPrimaryLanguage($locale ?? Locale::getDefault());

        if (!isset($cache[$locale])) {
            $currencies = ResourceBundle::create($locale, 'ICUDATA-curr')?->get('Currencies');
            $cache[$locale] = [];

            if ($currencies instanceof ResourceBundle) {
                foreach ($currencies as $code => $entry) {
                    $cache[$locale][$code] = [$entry->get(0), $entry->get(1)];
                }
            }
        }

        return $cache[$locale];
    }
}
