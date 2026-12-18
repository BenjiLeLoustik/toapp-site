<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

enum ReportReason: string
{
    case Scam = 'scam';
    case Inappropriate = 'inappropriate';
    case WrongInfo = 'wrong_info';
    case Cancelled = 'cancelled';
    case Duplicate = 'duplicate';
    case Other = 'other';

    public function icon(): string
    {
        return match ($this) {
            self::Scam => 'shield-alert',
            self::Inappropriate => 'eye-off',
            self::WrongInfo => 'file-warning',
            self::Cancelled => 'calendar-x',
            self::Duplicate => 'copy',
            self::Other => 'circle-help',
        };
    }

    public function label(): string
    {
        return 'event.report.reasons.' . $this->value . '.label';
    }

    public function description(): string
    {
        return 'event.report.reasons.' . $this->value . '.description';
    }
}
