<?php

declare(strict_types=1);

namespace App\Log\Enum;

enum LogLevel: string
{
    case Emergency = 'emergency';
    case Alert = 'alert';
    case Critical = 'critical';
    case Error = 'error';
    case Warning = 'warning';
    case Notice = 'notice';
    case Info = 'info';
    case Debug = 'debug';

    public function tone(): string
    {
        return match ($this) {
            self::Emergency, self::Alert, self::Critical, self::Error => 'danger',
            self::Warning => 'warning',
            self::Info => 'info',
            self::Notice, self::Debug => 'neutral',
        };
    }
}
