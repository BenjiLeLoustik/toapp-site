<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

use App\Icon\Enum\Icon;

enum ReportDecision: string
{
    case Dismissed = 'dismissed';
    case Correction = 'correction';
    case Warning = 'warning';
    case Cancelled = 'cancelled';

    public function icon(): Icon
    {
        return match ($this) {
            self::Dismissed => Icon::CircleCheck,
            self::Correction => Icon::Pencil,
            self::Warning => Icon::TriangleAlert,
            self::Cancelled => Icon::CalendarX,
        };
    }

    public function concernsOrganizer(): bool
    {
        return $this !== self::Dismissed;
    }
}
