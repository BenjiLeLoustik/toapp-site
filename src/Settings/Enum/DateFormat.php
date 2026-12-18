<?php

declare(strict_types=1);

namespace App\Settings\Enum;

enum DateFormat: string
{
    case DayFirst = 'day_first';
    case MonthFirst = 'month_first';
    case YearFirst = 'year_first';

    public function pattern(): string
    {
        return match ($this) {
            self::DayFirst => 'dd/MM/yyyy',
            self::MonthFirst => 'MM/dd/yyyy',
            self::YearFirst => 'yyyy-MM-dd',
        };
    }
}
