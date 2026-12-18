<?php

declare(strict_types=1);

namespace App\Dashboard\Task\Enum;

enum AdminTaskActivityType: string
{
    case Created = 'created';
    case Comment = 'comment';
    case Time = 'time';
    case Title = 'title';
    case Status = 'status';
    case Priority = 'priority';
    case Space = 'space';
    case Assignees = 'assignees';
    case DueAt = 'due_at';
    case Link = 'link';
    case Automatic = 'automatic';

    public function icon(): string
    {
        return match ($this) {
            self::Created => 'circle-plus',
            self::Comment => 'message-circle',
            self::Time => 'timer',
            self::Title => 'pencil',
            self::Status => 'circle-dot',
            self::Priority => 'flag',
            self::Space => 'folder',
            self::Assignees => 'users',
            self::DueAt => 'calendar',
            self::Link => 'link',
            self::Automatic => 'zap',
        };
    }

    public function isMessage(): bool
    {
        return $this === self::Comment || $this === self::Time;
    }
}
