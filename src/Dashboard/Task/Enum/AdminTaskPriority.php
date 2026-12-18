<?php

declare(strict_types=1);

namespace App\Dashboard\Task\Enum;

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

    public function icon(): string
    {
        return match ($this) {
            self::Urgent => 'flame',
            self::High => 'chevrons-up',
            self::Normal => 'equal',
            self::Low => 'chevrons-down',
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
