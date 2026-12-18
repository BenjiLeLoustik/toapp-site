<?php

declare(strict_types=1);

namespace App\Profile\Report\Enum;

enum UserReportStatus: string
{
    case Pending = 'pending';
    case Dismissed = 'dismissed';
    case Handled = 'handled';

    public function isClosed(): bool
    {
        return $this !== self::Pending;
    }

    public function label(): string
    {
        return 'member_report.status.' . $this->value;
    }
}
