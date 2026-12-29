<?php

declare(strict_types=1);

namespace App\Contact\Enum;

use App\Icon\Enum\Icon;

enum ContactEntryType: string
{
    case Reply = 'reply';
    case AutoReply = 'auto_reply';
    case Note = 'note';
    case Closed = 'closed';
    case Reopened = 'reopened';

    public const WRITABLE = [self::Reply, self::Note];

    public function icon(): Icon
    {
        return match ($this) {
            self::Reply => Icon::Mail,
            self::AutoReply => Icon::Bot,
            self::Note => Icon::NotebookPen,
            self::Closed => Icon::CircleCheck,
            self::Reopened => Icon::RotateCcw,
        };
    }
}
