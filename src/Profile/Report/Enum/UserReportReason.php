<?php

declare(strict_types=1);

namespace App\Profile\Report\Enum;

use App\Icon\Enum\Icon;

enum UserReportReason: string
{
    case Offensive = 'offensive';
    case FalseInformation = 'false_information';
    case Impersonation = 'impersonation';
    case Spam = 'spam';
    case Other = 'other';

    public function label(): string
    {
        return 'profile.report.reasons.' . $this->value . '.label';
    }

    public function description(): string
    {
        return 'profile.report.reasons.' . $this->value . '.description';
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Offensive => Icon::MessageSquareWarning,
            self::FalseInformation => Icon::CircleAlert,
            self::Impersonation => Icon::UserX,
            self::Spam => Icon::Megaphone,
            self::Other => Icon::Ellipsis,
        };
    }
}
