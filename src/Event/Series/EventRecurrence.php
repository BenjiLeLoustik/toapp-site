<?php

declare(strict_types=1);

namespace App\Event\Series;

use App\Event\Enum\EventFrequency;
use App\Service\FormatContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

class EventRecurrence
{
    public const MAX_DATES = 52;

    public function __construct(
        private FormatContext $format,
    ) {
    }

    public function dates(DateTimeInterface $startsAt, DateTimeInterface $endsAt, EventFrequency $frequency, DateTimeInterface $until): array
    {
        $start = $this->wall($startsAt);
        $duration = $start->diff($this->wall($endsAt));
        $last = $this->wall($until)->setTime(23, 59);
        $now = new DateTimeImmutable();
        $dates = [];

        for ($step = 1; count($dates) <= self::MAX_DATES; $step++) {
            $next = $this->shift($start, $frequency, $step);

            if ($next > $last) {
                break;
            }

            $stored = $this->format->toStorage($next);

            if ($stored > $now) {
                $dates[] = [$stored, $this->format->toStorage($next->add($duration))];
            }
        }

        return $dates;
    }

    private function shift(DateTimeImmutable $start, EventFrequency $frequency, int $step): DateTimeImmutable
    {
        if ($frequency !== EventFrequency::Monthly) {
            return $start->modify(sprintf('+%d weeks', $frequency === EventFrequency::Biweekly ? $step * 2 : $step));
        }

        $month = $start->modify('first day of this month')->modify(sprintf('+%d months', $step));

        return $month->setDate(
            (int) $month->format('Y'),
            (int) $month->format('n'),
            min((int) $start->format('j'), (int) $month->format('t')),
        );
    }

    public function wall(DateTimeInterface $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d H:i'), new DateTimeZone('UTC'));
    }
}
