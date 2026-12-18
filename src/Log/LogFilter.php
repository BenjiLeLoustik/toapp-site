<?php

declare(strict_types=1);

namespace App\Log;

use App\Log\Enum\LogLevel;
use App\Log\Enum\LogPeriod;

class LogFilter
{
    public function __construct(
        private string $query = '',
        private ?LogLevel $level = null,
        private string $channel = '',
        private ?LogPeriod $period = null,
        private array $levels = [],
    ) {
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getLevel(): ?LogLevel
    {
        return $this->level;
    }

    public function getChannel(): string
    {
        return $this->channel;
    }

    public function getPeriod(): ?LogPeriod
    {
        return $this->period;
    }

    public function accepts(?LogLevel $level): bool
    {
        return ($this->level === null || $this->level === $level)
            && ($this->levels === [] || in_array($level, $this->levels, true));
    }

    public function isActive(): bool
    {
        return $this->query !== '' || $this->level !== null || $this->channel !== '' || $this->period !== null;
    }

    public function parameters(): array
    {
        return array_filter([
            'q' => $this->query,
            'level' => $this->level?->value ?? '',
            'channel' => $this->channel,
            'period' => $this->period?->value ?? '',
        ], static fn (string $value): bool => $value !== '');
    }
}
