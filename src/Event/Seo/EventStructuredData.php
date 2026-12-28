<?php

declare(strict_types=1);

namespace App\Event\Seo;

use App\Entity\Event;
use App\Entity\EventTicket;
use App\Helper\MoneyHelper;
use App\Helper\StringHelper;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EventStructuredData
{
    private const CONTEXT = 'https://schema.org';

    private const DEFAULT_DECIMALS = 2;

    private const DESCRIPTION_LENGTH = 1000;

    private const ENCODING = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

    public function __construct(
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function encode(Event $event, ?int $remaining): ?string
    {
        if (!$event->isListed()) {
            return null;
        }

        return json_encode([
            '@context' => self::CONTEXT,
            '@graph' => [$this->event($event, $remaining), $this->breadcrumb($event)],
        ], self::ENCODING);
    }

    private function event(Event $event, ?int $remaining): array
    {
        $url = $this->url($event);
        $image = $event->getCoverPath() ?: $this->website->logo();
        $soldOut = $remaining === 0 || $event->isPast();

        return array_filter([
            '@type' => 'Event',
            '@id' => $url . '#event',
            'name' => $event->getTitle(),
            'description' => StringHelper::excerpt($event->getDescription(), self::DESCRIPTION_LENGTH),
            'url' => $url,
            'image' => $image === null || $image === '' ? null : [$this->absolute($image)],
            'startDate' => $this->date($event->getStartsAt()),
            'endDate' => $this->date($event->getEndsAt()),
            'eventStatus' => self::CONTEXT . '/EventScheduled',
            'eventAttendanceMode' => self::CONTEXT . '/OfflineEventAttendanceMode',
            'isAccessibleForFree' => !$event->hasPaidPrice(),
            'typicalAgeRange' => $event->getMinimumAge() === null ? null : $event->getMinimumAge() . '-',
            'maximumAttendeeCapacity' => $event->getCapacity(),
            'remainingAttendeeCapacity' => $remaining,
            'location' => $this->location($event),
            'organizer' => $this->organizer($event),
            'offers' => array_map(
                fn (EventTicket $ticket): array => $this->offer($event, $ticket, $url, $soldOut),
                iterator_to_array($event->getTickets(), false),
            ),
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    private function location(Event $event): array
    {
        $visible = $event->isAddressVisible();

        return [
            '@type' => 'Place',
            'name' => ($visible ? $event->getVenueName() : null) ?? $event->getCityName(),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $visible ? $event->getAddress() : null,
                'postalCode' => $event->getPostalCode(),
                'addressLocality' => $event->getCityName(),
                'addressRegion' => $event->getRegion(),
                'addressCountry' => $event->getCountryCode(),
            ]),
        ];
    }

    private function organizer(Event $event): array
    {
        $host = $event->getHost();

        if ($host !== null) {
            return [
                '@type' => 'Organization',
                'name' => $host->getName(),
                'url' => $this->routing->generate('establishment_show', ['slug' => $host->getSlug()], true),
            ];
        }

        $organizer = $event->getOrganizer();

        return [
            '@type' => 'Person',
            'name' => $organizer?->getFullName() ?: $this->translator->translate('event.organizer_fallback'),
            'url' => $this->routing->generate('profile_show', ['publicId' => $organizer?->getPublicId()], true),
        ];
    }

    private function offer(Event $event, EventTicket $ticket, string $url, bool $soldOut): array
    {
        $decimals = $this->website->findCurrency($event->getCurrency())?->getDecimals() ?? self::DEFAULT_DECIMALS;

        return array_filter([
            '@type' => 'Offer',
            'name' => $ticket->getName(),
            'price' => MoneyHelper::fromMinor($ticket->getPrice(), $decimals),
            'priceCurrency' => $event->getCurrency(),
            'availability' => self::CONTEXT . ($soldOut ? '/SoldOut' : '/InStock'),
            'validFrom' => $this->date($event->getPublishedAt()),
            'url' => $url,
        ], static fn (mixed $value): bool => $value !== null);
    }

    private function breadcrumb(Event $event): array
    {
        $category = $event->getCategory()?->translate();
        $items = [
            [$this->translator->translate('layout.nav.home'), $this->routing->generate('home_index', [], true)],
            [$this->translator->translate('category.index.title'), $this->routing->generate('category_index', [], true)],
            [$category?->getName(), $this->routing->generate('category_show', ['slug' => $category?->getSlug()], true)],
            [$event->getTitle(), $this->url($event)],
        ];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(static fn (int $index, array $item): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item[0],
                'item' => $item[1],
            ], array_keys($items), $items),
        ];
    }

    private function url(Event $event): string
    {
        return $this->routing->generate('event_show', ['slug' => $event->getSlug()], true);
    }

    private function absolute(string $path): string
    {
        return preg_match('#^https?://#', $path) === 1
            ? $path
            : rtrim($this->routing->generate('home_index', [], true), '/') . '/' . ltrim($path, '/');
    }

    private function date(?DateTimeImmutable $date): ?string
    {
        return $date?->setTimezone(new DateTimeZone($this->website->timezone()))->format(DateTimeInterface::ATOM);
    }
}
