<?php

declare(strict_types=1);

namespace App\Dashboard\Task\Enum;

use App\Icon\Enum\Icon;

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

    public function icon(): Icon
    {
        return match ($this) {
            self::Created => Icon::CirclePlus,
            self::Comment => Icon::MessageCircle,
            self::Time => Icon::Timer,
            self::Title => Icon::Pencil,
            self::Status => Icon::CircleDot,
            self::Priority => Icon::Flag,
            self::Space => Icon::Folder,
            self::Assignees => Icon::Users,
            self::DueAt => Icon::Calendar,
            self::Link => Icon::Link,
            self::Automatic => Icon::Zap,
        };
    }

    public function isMessage(): bool
    {
        return $this === self::Comment || $this === self::Time;
    }
}
