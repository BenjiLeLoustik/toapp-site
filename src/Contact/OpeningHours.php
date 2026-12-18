<?php

declare(strict_types=1);

namespace App\Contact;

use DateTimeImmutable;

class OpeningHours
{
    public const DAYS = [1, 2, 3, 4, 5, 6, 7];

    public const DEFAULT = [
        1 => [['09:00', '12:00'], ['14:00', '18:00']],
        2 => [['09:00', '12:00'], ['14:00', '18:00']],
        3 => [['09:00', '12:00'], ['14:00', '18:00']],
        4 => [['09:00', '12:00'], ['14:00', '18:00']],
        5 => [['09:00', '12:00'], ['14:00', '18:00']],
    ];

    public const MIDNIGHT = '24:00';

    public function __construct(
        private array $days,
    ) {
    }

    public function ranges(int $day): array
    {
        return $this->days[$day] ?? [];
    }

    public function isEmpty(): bool
    {
        return array_filter($this->days) === [];
    }

    public function isOpen(DateTimeImmutable $now): bool
    {
        return $this->closesAt($now) !== null;
    }

    public function closesAt(DateTimeImmutable $now): ?DateTimeImmutable
    {
        $time = $now->format('H:i');

        foreach ($this->ranges((int) $now->format('N')) as [$start, $end]) {
            if ($time >= $start && $time < $end) {
                return $now->modify($end);
            }
        }

        return null;
    }

    public function opensAt(DateTimeImmutable $now): ?DateTimeImmutable
    {
        foreach (range(0, 7) as $offset) {
            $day = $now->modify('+' . $offset . ' days');

            foreach ($this->ranges((int) $day->format('N')) as [$start]) {
                $opening = $day->modify($start);

                if ($opening > $now) {
                    return $opening;
                }
            }
        }

        return null;
    }

    public function groups(): array
    {
        $groups = [];

        foreach (self::DAYS as $day) {
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['ranges'] === $this->ranges($day)) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'ranges' => $this->ranges($day)];
            }
        }

        return $groups;
    }
}
