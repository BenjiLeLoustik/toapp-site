<?php

declare(strict_types=1);

namespace App\Alert\Enum;

use DateTimeImmutable;

enum AlertDays: string
{
    case Any = 'any';
    case Week = 'week';
    case Weekend = 'weekend';

    private const FRIDAY = 5;

    public function label(): string
    {
        return 'alert.days.' . $this->value;
    }

    public function accepts(DateTimeImmutable $date): bool
    {
        $weekend = (int) $date->format('N') >= self::FRIDAY;

        return match ($this) {
            self::Any => true,
            self::Week => !$weekend,
            self::Weekend => $weekend,
        };
    }
}
