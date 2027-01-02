<?php

declare(strict_types=1);

namespace App\Alert\Enum;

enum AlertFrequency: string
{
    case Instant = 'instant';
    case Daily = 'daily';
    case Weekly = 'weekly';

    public function label(): string
    {
        return 'alert.frequency.' . $this->value . '.label';
    }

    public function delay(): string
    {
        return match ($this) {
            self::Instant => '-1 minute',
            self::Daily => '-1 day',
            self::Weekly => '-7 days',
        };
    }
}
