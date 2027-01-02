<?php

declare(strict_types=1);

namespace App\Statistics;

use App\Statistics\Enum\StatisticsPeriod;
use DateTimeImmutable;

class TrendBuilder
{
    private const DAY_FORMAT = 'Y-m-d';

    public static function since(StatisticsPeriod $period): DateTimeImmutable
    {
        return $period->previous($period->start(new DateTimeImmutable('today')));
    }

    public function build(StatisticsPeriod $period, array $days): Trend
    {
        $today = new DateTimeImmutable('today');
        $start = $period->start($today);
        $points = [];

        for ($date = $start; $date <= $today; $date = $next) {
            $next = $date->modify($period->step());
            $end = min($next->modify('-1 day'), $today);
            $points[] = [
                'date' => $date,
                'value' => $this->sum($days, $date, $end),
                'previous' => $this->sum($days, $period->previous($date), $period->previous($end)),
            ];
        }

        return new Trend(
            $this->sum($days, $start, $today),
            $this->sum($days, $period->previous($start), $period->previous($today)),
            $points,
        );
    }

    private function sum(array $days, DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        $first = $from->format(self::DAY_FORMAT);
        $last = $to->format(self::DAY_FORMAT);

        return array_sum(array_filter(
            $days,
            static fn (string $day): bool => $day >= $first && $day <= $last,
            ARRAY_FILTER_USE_KEY,
        ));
    }
}
