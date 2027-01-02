<?php

declare(strict_types=1);

namespace App\Membership\Enum;

enum PlanFeature: string
{
    case Statistics = 'statistics';
    case Dates = 'dates';
    case PromoCodes = 'promo_codes';
    case Questions = 'questions';
    case Team = 'team';
    case Boosts = 'boosts';

    public function icon(): string
    {
        return match ($this) {
            self::Statistics => 'chart-column',
            self::Dates => 'calendar-plus',
            self::PromoCodes => 'ticket-percent',
            self::Questions => 'circle-help',
            self::Team => 'users',
            self::Boosts => 'rocket',
        };
    }
}
