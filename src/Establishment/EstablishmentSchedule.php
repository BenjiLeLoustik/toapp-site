<?php

declare(strict_types=1);

namespace App\Establishment;

use App\Entity\Establishment;
use App\Entity\EstablishmentHour;
use DateTimeImmutable;

class EstablishmentSchedule
{
    public const DAYS = [1, 2, 3, 4, 5, 6, 7];

    public function week(Establishment $establishment, ?DateTimeImmutable $now = null): array
    {
        $today = (int) ($now ?? new DateTimeImmutable())->format('N');
        $slots = $this->slots($establishment);
        $week = [];

        foreach (self::DAYS as $day) {
            $week[] = [
                'day' => $day,
                'label' => 'establishment.days.' . $day,
                'slots' => $slots[$day] ?? [],
                'today' => $day === $today,
            ];
        }

        return $week;
    }

    public function hasHours(Establishment $establishment): bool
    {
        return !$establishment->getHours()->isEmpty();
    }

    public function status(Establishment $establishment, ?DateTimeImmutable $now = null): ?array
    {
        if (!$this->hasHours($establishment)) {
            return null;
        }

        $now ??= new DateTimeImmutable();
        $day = (int) $now->format('N');
        $time = $now->format('H:i');
        $slots = $this->slots($establishment);
        $yesterday = $day === 1 ? 7 : $day - 1;

        foreach ($slots[$yesterday] ?? [] as $slot) {
            if ($slot['overnight'] && $time < $slot['closes']) {
                return ['open' => true, 'time' => $slot['closes'], 'day' => null];
            }
        }

        foreach ($slots[$day] ?? [] as $slot) {
            if ($time >= $slot['opens'] && ($slot['overnight'] || $time < $slot['closes'])) {
                return ['open' => true, 'time' => $slot['closes'], 'day' => null];
            }
        }

        foreach ($slots[$day] ?? [] as $slot) {
            if ($slot['opens'] > $time) {
                return ['open' => false, 'time' => $slot['opens'], 'day' => 0];
            }
        }

        for ($offset = 1; $offset <= 7; $offset++) {
            $next = (($day - 1 + $offset) % 7) + 1;

            if (($slots[$next] ?? []) !== []) {
                return ['open' => false, 'time' => $slots[$next][0]['opens'], 'day' => $offset === 1 ? 1 : $next + 10];
            }
        }

        return null;
    }

    private function slots(Establishment $establishment): array
    {
        $slots = [];

        foreach ($establishment->getHours() as $hour) {
            if (!$hour instanceof EstablishmentHour) {
                continue;
            }

            $slots[$hour->getDay()][] = [
                'opens' => $hour->getOpensAt(),
                'closes' => $hour->getClosesAt(),
                'overnight' => $hour->isOvernight(),
            ];
        }

        foreach ($slots as &$daySlots) {
            usort($daySlots, static fn (array $a, array $b): int => strcmp($a['opens'], $b['opens']));
        }

        return $slots;
    }
}
