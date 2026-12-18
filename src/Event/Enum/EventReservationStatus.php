<?php

namespace App\Event\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum EventReservationStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Refused = 'refused';
    case Cancelled = 'cancelled';

    public static function holdingPlaces(): array
    {
        return [self::Pending, self::Confirmed];
    }

    public function holdsPlaces(): bool
    {
        return in_array($this, self::holdingPlaces(), true);
    }
}