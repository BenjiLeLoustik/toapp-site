<?php

declare(strict_types=1);

namespace App\Website\Period\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum Period: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Day = 'day';
    case Night = 'night';

    public function label(): string
    {
        return match ($this) {
            self::Day => 'ToDay',
            self::Night => 'ToNight',
        };
    }

    public function other(): self
    {
        return $this === self::Day ? self::Night : self::Day;
    }

    public function defaultRange(): array
    {
        return match ($this) {
            self::Day => ['start' => '07:00', 'end' => '17:00'],
            self::Night => ['start' => '17:00', 'end' => '07:00'],
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}