<?php

declare(strict_types=1);

namespace App\Log\Enum;

use DateTimeImmutable;

enum LogPeriod: string
{
    case Today = 'today';
    case Week = '7d';
    case Month = '30d';

    public function since(): DateTimeImmutable
    {
        return new DateTimeImmutable(match ($this) {
            self::Today => 'today',
            self::Week => 'today -6 days',
            self::Month => 'today -29 days',
        });
    }
}
