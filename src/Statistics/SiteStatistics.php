<?php

declare(strict_types=1);

namespace App\Statistics;

use App\Event\Enum\EventReservationStatus;
use App\Repository\ArticleRepository;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\NewsletterSubscriberRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\InvalidArgumentException;
use App\Statistics\Enum\StatisticsPeriod;
use DateTimeImmutable;

class SiteStatistics
{
    private const DAY_FORMAT = 'Y-m-d';

    private const RANKING_LIMIT = 5;

    private array $figures = [];

    public function __construct(
        private EventRepository $events,
        private UserRepository $users,
        private EventReservationRepository $reservations,
        private ArticleRepository $articles,
        private NewsletterSubscriberRepository $subscribers,
    ) {
    }

    public function figure(string $name, StatisticsPeriod $period): array
    {
        return $this->figures[$name . '.' . $period->value] ??= $this->compute($name, $period);
    }

    public function statuses(StatisticsPeriod $period): array
    {
        $counts = $this->reservations->countByStatus($this->start($period));
        $statuses = [];

        foreach (EventReservationStatus::cases() as $status) {
            $statuses[] = ['status' => $status, 'value' => $counts[$status->value] ?? 0];
        }

        return $statuses;
    }

    public function topEvents(StatisticsPeriod $period): array
    {
        return $this->reservations->findTopEvents($this->start($period), self::RANKING_LIMIT);
    }

    public function topCities(StatisticsPeriod $period): array
    {
        return $this->reservations->findTopCities($this->start($period), self::RANKING_LIMIT);
    }

    private function compute(string $name, StatisticsPeriod $period): array
    {
        $today = new DateTimeImmutable('today');
        $since = $period->previous($period->start($today));
        [$days, $total] = match ($name) {
            'reservation' => [$this->reservations->countCreatedByDay($since), $this->reservations->count()],
            'place' => [$this->reservations->countPlacesByDay($since), $this->reservations->countPlaces()],
            'user' => [$this->users->countCreatedByDay($since), $this->users->count()],
            'event' => [$this->events->countPublishedByDay($since), $this->events->countPublished()],
            'article' => [$this->articles->countPublishedByDay($since), $this->articles->countPublished(null)],
            'subscriber' => [$this->subscribers->countCreatedByDay($since), $this->subscribers->countActive()],
            default => throw new InvalidArgumentException(sprintf('Unknown figure "%s".', $name)),
        };

        return ['trend' => $this->trend($period, $days), 'total' => $total];
    }

    private function start(StatisticsPeriod $period): DateTimeImmutable
    {
        return $period->start(new DateTimeImmutable('today'));
    }

    private function trend(StatisticsPeriod $period, array $days): Trend
    {
        $today = new DateTimeImmutable('today');
        $start = $period->start($today);
        $points = [];

        for ($date = $start; $date <= $today; $date = $next) {
            $next = $date->modify($period->step());
            $points[] = ['date' => $date, 'value' => $this->sum($days, $date, $next->modify('-1 day'))];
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
