<?php

declare(strict_types=1);

namespace App\Icon\Enum;

enum IconPack: string
{
    case Lucide = 'lucide';
    case Brand = 'brand';
    case Flaticon = 'flaticon';
    case Svg = 'svg';

    public static function stored(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $pack): bool => $pack->isStored()));
    }

    public function isStored(): bool
    {
        return match ($this) {
            self::Flaticon, self::Svg => true,
            default => false,
        };
    }

    public function label(): string
    {
        return 'icon.packs.' . $this->value;
    }
}
