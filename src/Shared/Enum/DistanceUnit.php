<?php

namespace App\Shared\Enum;

enum DistanceUnit: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Kilometer = 'km';
    case Mile = 'mi';

    public function fromKilometers(float $kilometers): float
    {
        return match ($this) {
            self::Kilometer => $kilometers,
            self::Mile => $kilometers / 1.609344,
        };
    }

    public function toKilometers(float $distance): float
    {
        return match ($this) {
            self::Kilometer => $distance,
            self::Mile => $distance * 1.609344,
        };
    }
}
