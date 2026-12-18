<?php

declare(strict_types=1);

namespace App\Profile\Report\Enum;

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

    public function icon(): string
    {
        return match ($this) {
            self::Offensive => 'message-square-warning',
            self::FalseInformation => 'circle-alert',
            self::Impersonation => 'user-x',
            self::Spam => 'megaphone',
            self::Other => 'ellipsis',
        };
    }
}
