<?php

declare(strict_types=1);

namespace App\Contact\Enum;

enum ContactStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Closed = 'closed';
}
