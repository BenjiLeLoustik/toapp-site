<?php

declare(strict_types=1);

namespace App\Alert;

use App\Entity\EventAlert;
use App\Event\Search\EventSearch;
use App\Helper\GeoHelper;
use App\Helper\StringHelper;
use App\Service\FormatContext;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeZone;

class AlertMatcher
{
    public function __construct(
        private EventSearch $search,
        private FormatContext $format,
        private WebsiteContext $website,
    ) {
    }

    public function match(EventAlert $alert, array $rows): array
    {
        $matches = [];

        foreach ($rows as $row) {
            $key = $row['series'] === null ? 'e' . $row['id'] : 's' . $row['series'];

            if (!isset($matches[$key]) && $this->accepts($alert, $row)) {
                $matches[$key] = $row;
            }
        }

        return array_values($matches);
    }

    private function accepts(EventAlert $alert, array $row): bool
    {
        return (int) $row['organizer'] !== $alert->getUser()?->getId()
            && new DateTimeImmutable((string) $row['publishedAt']) > $alert->getCheckedAt()
            && (!$alert->getCategories() || in_array((int) $row['category'], $alert->getCategories(), true))
            && $this->acceptsPlace($alert, $row)
            && $this->acceptsDate($alert, $row)
            && ($alert->getPrice()?->accepts($this->search->price($row)) ?? true)
            && $this->acceptsKeywords($alert, $row);
    }

    private function acceptsPlace(EventAlert $alert, array $row): bool
    {
        $locality = $alert->getLocality();

        return $locality === null || GeoHelper::distance(
            $locality->getLatitude(),
            $locality->getLongitude(),
            (float) $row['latitude'],
            (float) $row['longitude'],
        ) <= $alert->getRadius();
    }

    private function acceptsDate(EventAlert $alert, array $row): bool
    {
        $timezone = new DateTimeZone($this->format->timezone());
        $startsAt = (new DateTimeImmutable((string) $row['startsAt']))->setTimezone($timezone);
        $endsAt = (new DateTimeImmutable((string) $row['endsAt']))->setTimezone($timezone);
        $moment = $alert->getMoment();

        return $alert->getDays()->accepts($startsAt)
            && ($moment === null || $this->website->period()->range($moment)->contains($startsAt))
            && ($alert->getStartsOn() === null || $endsAt->format('Y-m-d') >= $alert->getStartsOn()->format('Y-m-d'))
            && ($alert->getEndsOn() === null || $startsAt->format('Y-m-d') <= $alert->getEndsOn()->format('Y-m-d'));
    }

    private function acceptsKeywords(EventAlert $alert, array $row): bool
    {
        $words = array_filter(explode('-', StringHelper::slug($alert->getKeywords())));

        if ($words === []) {
            return true;
        }

        $text = StringHelper::slug($row['title'] . ' ' . $row['city'] . ' ' . $row['description']);

        foreach ($words as $word) {
            if (!str_contains($text, $word)) {
                return false;
            }
        }

        return true;
    }
}
