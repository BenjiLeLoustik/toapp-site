<?php

declare(strict_types=1);

namespace App\Event\Search;

use DateTimeImmutable;
use DateTimeZone;

enum EventDate: string
{
    case Today = 'today';
    case Tomorrow = 'tomorrow';
    case Weekend = 'weekend';
    case Week = 'week';
    case Month = 'month';

    private const SATURDAY = 6;

    public function label(): string
    {
        return 'event.search.dates.' . $this->value;
    }

    public function range(string $timezone): array
    {
        $today = new DateTimeImmutable('today', new DateTimeZone($timezone));
        $saturday = (int) $today->format('N') > self::SATURDAY ? $today->modify('-1 day') : $today->modify('saturday this week');

        [$start, $end] = match ($this) {
            self::Today => [$today, $today->modify('+1 day')],
            self::Tomorrow => [$today->modify('+1 day'), $today->modify('+2 days')],
            self::Weekend => [$saturday, $saturday->modify('+2 days')],
            self::Week => [$today, $today->modify('+7 days')],
            self::Month => [$today, $today->modify('+30 days')],
        };
        $storage = new DateTimeZone(date_default_timezone_get());

        return [$start->setTimezone($storage), $end->setTimezone($storage)];
    }
}
