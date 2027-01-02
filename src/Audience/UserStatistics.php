<?php

declare(strict_types=1);

namespace App\Audience;

use App\Audience\Enum\AudienceSubject;
use App\Entity\User;
use App\Provider\ProviderManager;
use App\Repository\ContentStatRepository;
use App\Repository\EstablishmentRepository;
use App\Repository\EventFavoriteRepository;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\ServiceRequestRepository;
use App\Repository\UserFollowRepository;
use App\Statistics\Enum\StatisticsPeriod;
use App\Statistics\TrendBuilder;
use DateTimeImmutable;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class UserStatistics
{
    private const ICONS = [
        'views' => 'eye',
        'places' => 'ticket',
        'favorites' => 'heart',
        'shares' => 'share-2',
        'followers' => 'user-plus',
        'requests' => 'inbox',
    ];

    public function __construct(
        private ContentStatRepository $stats,
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private EventFavoriteRepository $favorites,
        private EstablishmentRepository $establishments,
        private ServiceRequestRepository $requests,
        private UserFollowRepository $follows,
        private ProviderManager $providers,
        private TrendBuilder $trends,
        private RoutingManagerInterface $routing,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function overview(User $user, StatisticsPeriod $period, string $key): array
    {
        $contents = $this->contents($user);
        $current = $contents[$key] ?? null;

        $today = new DateTimeImmutable('today');
        $start = $period->start($today);
        $days = $this->days($user, $period, $current === null ? $contents : [$key => $current]);
        $figures = [];

        foreach ($days as $name => $values) {
            $figures[$name] = ['icon' => self::ICONS[$name], 'trend' => $this->trends->build($period, $values)];
        }

        $rows = $this->rows($contents, $start);

        return [
            'current' => $current,
            'figures' => $figures,
            'rows' => $rows,
            'average' => $figures['views']['trend']->value / ($start->diff($today)->days + 1),
            'weekdays' => $period === StatisticsPeriod::Week ? [] : $this->weekdays($days['views'], $start),
            'funnel' => $this->funnel($rows, $current),
            'held' => $current !== null && $current['subject'] === AudienceSubject::Event ? $this->reservations->countHeldPlaces($current['entity']) : null,
        ];
    }

    private function contents(User $user): array
    {
        $contents = [];
        $provider = $user->isProvider() ? $this->providers->forOwner($user) : null;
        $this->add($contents, AudienceSubject::Profile, $user, $this->translator->translate('statistics.profile'), 'user', 'profile_show', ['publicId' => $user->getPublicId()]);

        if ($provider !== null) {
            $this->add($contents, AudienceSubject::Provider, $provider, $provider->getName(), 'briefcase-business', 'provider_show', ['slug' => $provider->getSlug()]);
        }

        foreach ($this->establishments->findApprovedForOwner($user) as $establishment) {
            $this->add($contents, AudienceSubject::Establishment, $establishment, $establishment->getName(), 'store', 'establishment_show', ['slug' => $establishment->getSlug()]);
        }

        foreach ($this->events->findByOrganizer($user) as $event) {
            if ($event->getPublishedAt() !== null) {
                $this->add($contents, AudienceSubject::Event, $event, $event->getTitle(), 'calendar-days', 'event_show', ['slug' => $event->getSlug()], $event->getStartsAt());
            }
        }

        return $contents;
    }

    private function add(array &$contents, AudienceSubject $subject, object $entity, string $name, string $icon, string $route, array $parameters, ?DateTimeImmutable $date = null): void
    {
        $id = (int) $entity->getId();
        $key = $subject->value . '-' . $id;
        $contents[$key] = [
            'key' => $key,
            'id' => $id,
            'subject' => $subject,
            'entity' => $entity,
            'name' => $name,
            'icon' => $icon,
            'date' => $date,
            'cover' => $subject === AudienceSubject::Profile ? $entity->getAvatarPath() : ($entity->getCoverPath() ?? ($subject === AudienceSubject::Event ? null : $entity->getLogoPath())),
            'url' => $this->routing->generate($route, $parameters),
        ];
    }

    private function days(User $user, StatisticsPeriod $period, array $contents): array
    {
        $since = TrendBuilder::since($period);
        $ids = $this->ids($contents);
        $audience = $this->stats->findDays($ids, $since);
        $events = $ids[AudienceSubject::Event->value] ?? [];
        $days = ['views' => $audience['views']];

        if ($events !== []) {
            $days['places'] = $this->reservations->countPlacesByDayForEvents($events, $since);
            $days['favorites'] = $this->favorites->countByDayForEvents($events, $since);
        }

        $days['shares'] = $audience['shares'];

        if (isset($ids[AudienceSubject::Profile->value])) {
            $days['followers'] = $this->follows->countFollowersByDay($user, $since);
        }

        foreach ($contents as $content) {
            if ($content['subject'] === AudienceSubject::Provider) {
                $days['requests'] = $this->requests->countByDayForProvider($content['entity'], $since);
            }
        }

        return $days;
    }

    private function weekdays(array $views, DateTimeImmutable $start): array
    {
        $weekdays = [];
        $monday = new DateTimeImmutable('monday this week');

        for ($offset = 0; $offset < 7; ++$offset) {
            $weekdays[] = ['date' => $monday->modify(sprintf('+%d days', $offset)), 'total' => 0];
        }

        foreach ($views as $day => $total) {
            $date = new DateTimeImmutable($day);

            if ($date >= $start) {
                $weekdays[(int) $date->format('N') - 1]['total'] += $total;
            }
        }

        return $weekdays;
    }

    private function funnel(array $rows, ?array $current): ?array
    {
        $events = array_filter(
            $rows,
            static fn (array $row): bool => $row['subject'] === AudienceSubject::Event && ($current === null || $row['key'] === $current['key']),
        );

        if ($events === []) {
            return null;
        }

        return [
            'views' => array_sum(array_column($events, 'views')),
            'favorites' => array_sum(array_column($events, 'favorites')),
            'places' => array_sum(array_column($events, 'places')),
        ];
    }

    private function rows(array $contents, DateTimeImmutable $since): array
    {
        $ids = $this->ids($contents);
        $events = $ids[AudienceSubject::Event->value] ?? [];
        $places = $this->reservations->countPlacesByEvent($events, $since);
        $favorites = $this->favorites->countByEvent($events, $since);
        $audience = [];

        foreach ($ids as $subject => $list) {
            $audience[$subject] = $this->stats->totals(AudienceSubject::from($subject), $list, $since);
        }

        $rows = array_map(static function (array $content) use ($audience, $places, $favorites): array {
            $event = $content['subject'] === AudienceSubject::Event;

            return $content + ($audience[$content['subject']->value][$content['id']] ?? ['views' => 0, 'shares' => 0]) + [
                'places' => $event ? $places[$content['id']] ?? 0 : null,
                'favorites' => $event ? $favorites[$content['id']] ?? 0 : null,
            ];
        }, array_values($contents));

        usort($rows, static fn (array $a, array $b): int => $b['views'] <=> $a['views'] ?: ($b['places'] ?? 0) <=> ($a['places'] ?? 0));

        return $rows;
    }

    private function ids(array $contents): array
    {
        $ids = [];

        foreach ($contents as $content) {
            $ids[$content['subject']->value][] = $content['id'];
        }

        return $ids;
    }
}
