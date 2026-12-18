<?php

declare(strict_types=1);

namespace App\Statistics\Enum;

use DateTimeImmutable;

enum StatisticsPeriod: string
{
    case Week = '7d';
    case Month = '30d';
    case Quarter = '3m';
    case Year = '12m';

    public static function default(): self
    {
        return self::Month;
    }

    public function start(DateTimeImmutable $today): DateTimeImmutable
    {
        return match ($this) {
            self::Week => $today->modify('-6 days'),
            self::Month => $today->modify('-29 days'),
            self::Quarter => $today->modify('-90 days'),
            self::Year => $today->modify('first day of this month')->modify('-11 months'),
        };
    }

    public function previous(DateTimeImmutable $date): DateTimeImmutable
    {
        return $date->modify(match ($this) {
            self::Week => '-7 days',
            self::Month => '-30 days',
            self::Quarter => '-91 days',
            self::Year => '-1 year',
        });
    }

    public function step(): string
    {
        return match ($this) {
            self::Week, self::Month => '+1 day',
            self::Quarter => '+7 days',
            self::Year => '+1 month',
        };
    }

    public function labelInterval(): int
    {
        return match ($this) {
            self::Week => 1,
            self::Month => 7,
            self::Quarter => 3,
            self::Year => 2,
        };
    }

    public function shortPattern(): string
    {
        return $this === self::Year ? 'MMM' : 'd MMM';
    }

    public function longPattern(): string
    {
        return $this === self::Year ? 'MMMM y' : 'd MMMM y';
    }
}
