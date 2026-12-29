<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

use App\Icon\Enum\Icon;

enum ReportReason: string
{
    case Scam = 'scam';
    case Inappropriate = 'inappropriate';
    case WrongInfo = 'wrong_info';
    case Cancelled = 'cancelled';
    case Duplicate = 'duplicate';
    case Other = 'other';

    public function icon(): Icon
    {
        return match ($this) {
            self::Scam => Icon::ShieldAlert,
            self::Inappropriate => Icon::EyeOff,
            self::WrongInfo => Icon::FileWarning,
            self::Cancelled => Icon::CalendarX,
            self::Duplicate => Icon::Copy,
            self::Other => Icon::CircleHelp,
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
