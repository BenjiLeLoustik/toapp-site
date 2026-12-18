<?php

declare(strict_types=1);

namespace App\Website\Period;

class PeriodSlot
{
    public function __construct(
        private PeriodRange $range,
        private string $timezone,
    ) {
    }

    public function getRange(): PeriodRange
    {
        return $this->range;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }
}
