<?php

declare(strict_types=1);

namespace App\Event\Report\Enum;

enum ReportStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Closed = 'closed';
}
