<?php

declare(strict_types=1);

namespace App\Dashboard\Task\Enum;

use App\Icon\Enum\Icon;

enum AdminTaskPriority: string
{
    case Urgent = 'urgent';
    case High = 'high';
    case Normal = 'normal';
    case Low = 'low';

    public function label(): string
    {
        return 'task.priority.' . $this->value;
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Urgent => Icon::Flame,
            self::High => Icon::ChevronsUp,
            self::Normal => Icon::Equal,
            self::Low => Icon::ChevronsDown,
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Urgent => 0,
            self::High => 1,
            self::Normal => 2,
            self::Low => 3,
        };
    }
}
