<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

use App\Icon\Enum\Icon;

enum ReportParty: string
{
    case Reporter = 'reporter';
    case Organizer = 'organizer';
    case Team = 'team';

    public function icon(): Icon
    {
        return match ($this) {
            self::Reporter => Icon::Flag,
            self::Organizer => Icon::CalendarDays,
            self::Team => Icon::NotebookPen,
        };
    }
}
