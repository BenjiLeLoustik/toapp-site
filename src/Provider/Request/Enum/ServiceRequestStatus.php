<?php

declare(strict_types=1);

namespace App\Provider\Request\Enum;

enum ServiceRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Refused = 'refused';
    case Cancelled = 'cancelled';

    public static function open(): array
    {
        return [self::Pending, self::Accepted];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
