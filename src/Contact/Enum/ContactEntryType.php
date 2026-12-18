<?php

declare(strict_types=1);

namespace App\Contact\Enum;

enum ContactEntryType: string
{
    case Reply = 'reply';
    case AutoReply = 'auto_reply';
    case Note = 'note';
    case Closed = 'closed';
    case Reopened = 'reopened';

    public const WRITABLE = [self::Reply, self::Note];

    public function icon(): string
    {
        return match ($this) {
            self::Reply => 'mail',
            self::AutoReply => 'bot',
            self::Note => 'notebook-pen',
            self::Closed => 'circle-check',
            self::Reopened => 'rotate-ccw',
        };
    }
}
