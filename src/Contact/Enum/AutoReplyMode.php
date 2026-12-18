<?php

declare(strict_types=1);

namespace App\Contact\Enum;

enum AutoReplyMode: string
{
    case Never = 'never';
    case Closed = 'closed';
    case Always = 'always';
}
