<?php

declare(strict_types=1);

namespace App\Wallet\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;
use DateTimeImmutable;

enum HistoryPeriod: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Week = 'week';
    case Month = 'month';
    case Quarter = 'quarter';
    case Year = 'year';

    public function since(): DateTimeImmutable
    {
        return new DateTimeImmutable(match ($this) {
            self::Week => '-7 days',
            self::Month => '-30 days',
            self::Quarter => '-3 months',
            self::Year => '-1 year',
        });
    }
}
