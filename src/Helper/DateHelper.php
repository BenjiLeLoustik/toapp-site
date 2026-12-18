<?php

namespace App\Helper;

use App\Shared\Exception\InvalidArgumentException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use IntlDateFormatter;
use Locale;

class DateHelper
{
    public const STYLES = [
        'none' => IntlDateFormatter::NONE,
        'short' => IntlDateFormatter::SHORT,
        'medium' => IntlDateFormatter::MEDIUM,
        'long' => IntlDateFormatter::LONG,
        'full' => IntlDateFormatter::FULL,
    ];

    private const UNITS = [
        'year' => 31536000,
        'month' => 2592000,
        'week' => 604800,
        'day' => 86400,
        'hour' => 3600,
        'minute' => 60,
    ];

    private static array $formatters = [];

    private function __construct()
    {
    }

    public static function toDateTime(
        DateTimeInterface|string|int|null $date,
        ?string $timezone = null
    ): ?DateTimeImmutable {
        if ($date === null || $date === '') {
            return null;
        }

        try {
            $zone = $timezone !== null ? new DateTimeZone($timezone) : null;
            $result = match (true) {
                $date instanceof DateTimeImmutable => $date,
                $date instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($date),
                is_int($date) => new DateTimeImmutable('@' . $date),
                default => new DateTimeImmutable($date, $zone),
            };
        } catch (\Exception) {
            return null;
        }

        return $zone !== null ? $result->setTimezone($zone) : $result;
    }

    public static function format(
        DateTimeInterface|string|int|null $date,
        string $dateStyle = 'medium',
        string $timeStyle = 'none',
        ?string $locale = null,
        ?string $timezone = null,
        ?string $pattern = null,
    ): string {
        $date = self::toDateTime($date, $timezone);

        if ($date === null) {
            return '';
        }

        $formatter = self::formatter(
            $locale ?? Locale::getDefault(),
            $dateStyle,
            $timeStyle,
            $timezone ?? $date->getTimezone()->getName(),
            $pattern,
        );

        $formatted = $formatter->format($date);

        return is_string($formatted) ? $formatted : '';
    }

    public static function pattern(string $locale, string $dateStyle, string $timeStyle): string
    {
        return (string) self::formatter($locale, $dateStyle, $timeStyle, 'UTC', null)->getPattern();
    }

    public static function range(
        DateTimeInterface|string|int|null $start,
        DateTimeInterface|string|int|null $end = null,
        ?string $locale = null,
        ?string $timezone = null,
        bool $withTime = true,
        string $separator = ' – ',
    ): string {
        $start = self::toDateTime($start, $timezone);
        $end = self::toDateTime($end, $timezone);

        if ($start === null) {
            return '';
        }

        $timeStyle = $withTime ? 'short' : 'none';
        $from = self::format($start, 'long', $timeStyle, $locale, $timezone);

        if ($end === null || $end == $start) {
            return $from;
        }

        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $withTime
                ? $from . $separator . self::format($end, 'none', 'short', $locale, $timezone)
                : $from;
        }

        return $from . $separator . self::format($end, 'long', $timeStyle, $locale, $timezone);
    }

    public static function diff(
        DateTimeInterface|string|int|null $date,
        DateTimeInterface|string|int|null $now = null
    ): ?array {
        $date = self::toDateTime($date);
        $now = self::toDateTime($now ?? 'now');

        if ($date === null || $now === null) {
            return null;
        }

        $seconds = $date->getTimestamp() - $now->getTimestamp();
        $absolute = abs($seconds);

        foreach (self::UNITS as $unit => $length) {
            if ($absolute >= $length) {
                return [
                    'unit' => $unit,
                    'count' => intdiv($absolute, $length),
                    'future' => $seconds > 0
                ];
            }
        }

        return [
            'unit' => 'second',
            'count' => $absolute,
            'future' => $seconds > 0
        ];
    }

    public static function isToday(DateTimeInterface|string|int|null $date, ?string $timezone = null): bool
    {
        $date = self::toDateTime($date, $timezone);

        if ($date === null) {
            return false;
        }

        $now = new DateTimeImmutable('now', $date->getTimezone());

        return $date->format('Y-m-d') === $now->format('Y-m-d');
    }

    public static function isPast(DateTimeInterface|string|int|null $date): bool
    {
        $date = self::toDateTime($date);

        return $date !== null && $date < new DateTimeImmutable();
    }

    public static function toUtc(DateTimeInterface|string|int|null $date, ?string $timezone = null): ?DateTimeImmutable
    {
        return self::toDateTime($date, $timezone)?->setTimezone(new DateTimeZone('UTC'));
    }

    public static function isValidTimezone(?string $timezone): bool
    {
        return $timezone !== null && in_array($timezone, DateTimeZone::listIdentifiers(), true);
    }

    private static function formatter(
        string $locale,
        string $dateStyle,
        string $timeStyle,
        string $timezone,
        ?string $pattern
    ): IntlDateFormatter {
        $key = implode('|', [$locale, $dateStyle, $timeStyle, $timezone, $pattern ?? '']);

        return self::$formatters[$key] ??= new IntlDateFormatter(
            $locale,
            self::style($dateStyle),
            self::style($timeStyle),
            $timezone,
            null,
            $pattern,
        );
    }

    private static function style(string $style): int
    {
        return self::STYLES[$style] ?? throw new InvalidArgumentException('date.invalid_style', [
            'style' => $style,
            'styles' => implode(', ', array_keys(self::STYLES)),
        ]);
    }
}