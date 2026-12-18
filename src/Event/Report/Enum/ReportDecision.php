<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

enum ReportDecision: string
{
    case Dismissed = 'dismissed';
    case Correction = 'correction';
    case Warning = 'warning';
    case Cancelled = 'cancelled';

    public function icon(): string
    {
        return match ($this) {
            self::Dismissed => 'circle-check',
            self::Correction => 'pencil',
            self::Warning => 'triangle-alert',
            self::Cancelled => 'calendar-x',
        };
    }

    public function concernsOrganizer(): bool
    {
        return $this !== self::Dismissed;
    }
}
