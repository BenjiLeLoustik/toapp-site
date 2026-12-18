<?php

declare(strict_types=1);

namespace App\Settings\Enum;

enum TimeFormat: string
{
    case Hours24 = '24h';
    case Hours12 = '12h';

    public function pattern(): string
    {
        return match ($this) {
            self::Hours24 => 'HH:mm',
            self::Hours12 => "h:mm\u{00A0}a",
        };
    }
}
