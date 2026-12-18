<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

enum ReportParty: string
{
    case Reporter = 'reporter';
    case Organizer = 'organizer';
    case Team = 'team';

    public function icon(): string
    {
        return match ($this) {
            self::Reporter => 'flag',
            self::Organizer => 'calendar-days',
            self::Team => 'notebook-pen',
        };
    }
}
