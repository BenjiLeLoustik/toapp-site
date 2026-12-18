<?php

namespace App\Helper;

use App\Shared\Exception\InvalidArgumentException;
use Locale;
use NumberFormatter;

class MoneyHelper
{
    private static array $formatters = [];

    private function __construct()
    {
    }

    public static function toMinor(string|int|float $amount, int $decimals): int
    {
        $value = match (true) {
            is_int($amount) => (string) $amount,
            is_float($amount) => sprintf('%.' . ($decimals + 1) . 'F', $amount),
            default => str_replace(
                [' ', "\u{00A0}", "\u{202F}", ','],
                ['', '', '', '.'],
                trim($amount)
            ),
        };

        if (preg_match('/^([-+])?(\d*)(?:\.(\d*))?$/', $value, $matches) !== 1 || ($matches[2] === '' && ($matches[3] ?? '') === '')) {
            throw new InvalidArgumentException('money.invalid_amount', [
                'amount' => $value
            ]);
        }

        $fraction = $matches[3] ?? '';
        $minor = (int) (($matches[2] !== '' ? $matches[2] : '0') . str_pad(substr($fraction, 0, $decimals), $decimals, '0'));

        if ((int) ($fraction[$decimals] ?? '0') >= 5) {
            $minor++;
        }

        return $matches[1] === '-' ? -$minor : $minor;
    }

    public static function fromMinor(int $minor, int $decimals): string
    {
        $sign = $minor < 0 ? '-' : '';
        $digits = (string) abs($minor);

        if ($decimals <= 0) {
            return $sign . $digits;
        }

        $digits = str_pad($digits, $decimals + 1, '0', STR_PAD_LEFT);

        return $sign . substr($digits, 0, -$decimals) . '.' . substr($digits, -$decimals);
    }

    public static function format(
        int $minor,
        string $code,
        int $decimals,
        ?string $locale = null,
        ?string $symbol = null,
        bool $trim = false,
    ): string {
        $code = strtoupper($code);
        $iso = self::isIsoCode($code);
        $digits = $trim && $minor % (10 ** max(0, $decimals)) === 0 ? 0 : max(0, $decimals);
        $formatter = self::formatter(
            $locale ?? Locale::getDefault(),
            $iso ? $code : 'XXX',
            $digits,
            $symbol ?? ($iso ? null : $code)
        );
        $formatted = $formatter->format((float) self::fromMinor($minor, $decimals));

        return is_string($formatted) ? $formatted : self::fromMinor($minor, $decimals) . ' ' . $code;
    }

    public static function symbol(string $code, ?string $locale = null): string
    {
        $code = strtoupper($code);

        if (!self::isIsoCode($code)) {
            return $code;
        }

        return self::formatter($locale ?? Locale::getDefault(), $code, 2, null)
            ->getSymbol(NumberFormatter::CURRENCY_SYMBOL);
    }

    private static function isIsoCode(string $code): bool
    {
        return preg_match('/^[A-Z]{3}$/', $code) === 1;
    }

    private static function formatter(string $locale, string $currency, int $digits, ?string $symbol): NumberFormatter
    {
        $key = implode('|', [$locale, $currency, $digits, $symbol ?? '']);

        if (!isset(self::$formatters[$key])) {
            $formatter = new NumberFormatter($locale . '@currency=' . $currency, NumberFormatter::CURRENCY);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $digits);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $digits);

            if ($symbol !== null) {
                $formatter->setSymbol(NumberFormatter::CURRENCY_SYMBOL, $symbol);
            }

            self::$formatters[$key] = $formatter;
        }

        return self::$formatters[$key];
    }
}