<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Entity\Locality;
use App\Entity\NewsletterSubscriber;
use App\Event\Search\EventDate;
use App\Event\Search\EventSearch;
use App\Repository\NewsletterSubscriberRepository;
use App\Repository\UserRepository;
use App\User\UserLocation;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeZone;

class WeeklyDigest
{
    public const EVENTS = 6;

    private const BATCH = 50;
    private const SEND_AT = 'thursday this week 08:00';
    private const MAX_CONSECUTIVE_FAILURES = 3;

    private array $selections = [];

    public function __construct(
        private NewsletterSubscriberRepository $subscribers,
        private UserRepository $users,
        private UserLocation $location,
        private EventSearch $search,
        private NewsletterMailer $mailer,
        private WebsiteContext $website,
    ) {
    }

    public function window(?DateTimeImmutable $now = null): ?DateTimeImmutable
    {
        $timezone = new DateTimeZone($this->website->timezone());
        $now = ($now ?? new DateTimeImmutable())->setTimezone($timezone);
        $window = new DateTimeImmutable(self::SEND_AT, $timezone);

        return $now >= $window ? $window->setTimezone(new DateTimeZone(date_default_timezone_get())) : null;
    }

    public function sendDue(): int
    {
        $window = $this->window();

        if ($window === null) {
            return 0;
        }

        $sent = 0;
        $failures = 0;

        foreach ($this->subscribers->findDigestRecipients($window, self::BATCH) as $subscriber) {
            $selection = $this->selection($subscriber);
            $delivered = $selection['events'] === [] || $this->mailer->digest($subscriber, $selection);
            $this->subscribers->save($subscriber->markDigestSent(), true);

            if ($delivered) {
                $failures = 0;
                $sent += $selection['events'] === [] ? 0 : 1;

                continue;
            }

            if (++$failures >= self::MAX_CONSECUTIVE_FAILURES) {
                break;
            }
        }

        return $sent;
    }

    public function selection(NewsletterSubscriber $subscriber): array
    {
        $locality = $subscriber->getLocality() ?? $this->memberLocality($subscriber);
        $key = $locality?->getId() ?? 0;

        return $this->selections[$key] ??= $this->select($locality);
    }

    private function select(?Locality $locality): array
    {
        $radius = $this->website->searchRadius();
        $week = ['date' => EventDate::Week->value];
        $query = $locality === null ? [] : ['locality' => (string) $locality->getId(), 'radius' => (string) $radius];
        $events = $this->search->nearby([...$week, ...$query], self::EVENTS, true);
        $near = $locality !== null && $events !== [];

        if ($locality !== null && $events === []) {
            $events = $this->search->nearby($week, self::EVENTS, true);
            $query = [];
        }

        return [
            'locality' => $locality,
            'near' => $near,
            'radius' => $radius,
            'query' => [...$week, ...$query],
            'events' => $events,
        ];
    }

    private function memberLocality(NewsletterSubscriber $subscriber): ?Locality
    {
        $user = $this->users->findOneBy(['email' => $subscriber->getEmail()]);

        return $user === null ? null : $this->location->find($this->location->data($user)['locality']);
    }
}
