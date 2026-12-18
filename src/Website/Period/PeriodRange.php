<?php

declare(strict_types=1);

namespace App\Website\Period;

use App\Shared\Exception\InvalidArgumentException;
use DateTimeInterface;

class PeriodRange
{
    private const PATTERN = '/^([01]\d|2[0-3]):[0-5]\d$/';

    public function __construct(
        private string $start,
        private string $end,
    ) {
        foreach ([$start, $end] as $time) {
            if (preg_match(self::PATTERN, $time) !== 1) {
                throw new InvalidArgumentException('period.invalid_time', [
                    'time' => $time
                ]);
            }
        }
    }

    public static function fromArray(array $range): self
    {
        return new self((string) ($range['start'] ?? ''), (string) ($range['end'] ?? ''));
    }

    public function getStart(): string
    {
        return $this->start;
    }

    public function getEnd(): string
    {
        return $this->end;
    }

    public function toArray(): array
    {
        return [
            'start' => $this->start,
            'end' => $this->end
        ];
    }

    public function isOvernight(): bool
    {
        return self::minutes($this->start) > self::minutes($this->end);
    }

    public function contains(DateTimeInterface $date): bool
    {
        $time = (int) $date->format('G') * 60 + (int) $date->format('i');
        $start = self::minutes($this->start);
        $end = self::minutes($this->end);

        return match (true) {
            $start === $end => true,
            $start < $end => $time >= $start && $time < $end,
            default => $time >= $start || $time < $end,
        };
    }

    private static function minutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }
}