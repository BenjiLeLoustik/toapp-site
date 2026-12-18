<?php

declare(strict_types=1);

namespace App\Event\Calendar;

use App\Entity\Event;
use App\Entity\User;
use App\Helper\GeoHelper;
use App\Repository\EventReservationRepository;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EventCalendar
{
    private const UTC_FORMAT = 'Ymd\THis\Z';

    private const ISO_FORMAT = 'Y-m-d\TH:i:s\Z';

    private const DESCRIPTION_LENGTH = 500;

    private const LINE_LENGTH = 74;

    private const GOOGLE_URL = 'https://calendar.google.com/calendar/render';

    private const OUTLOOK_URL = 'https://outlook.live.com/calendar/0/action/compose';

    public function __construct(
        private EventReservationRepository $reservations,
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function links(Event $event, ?User $user): array
    {
        $details = $this->details($event, $user);
        $start = $this->utc($event->getStartsAt());
        $end = $this->utc($event->getEndsAt() ?? $event->getStartsAt());

        return [
            'google' => self::GOOGLE_URL . '?' . http_build_query([
                'action' => 'TEMPLATE',
                'text' => $event->getTitle(),
                'dates' => $start->format(self::UTC_FORMAT) . '/' . $end->format(self::UTC_FORMAT),
                'details' => $details,
                'location' => $this->location($event, $user),
            ]),
            'outlook' => self::OUTLOOK_URL . '?' . http_build_query([
                'path' => '/calendar/action/compose',
                'rru' => 'addevent',
                'subject' => $event->getTitle(),
                'startdt' => $start->format(self::ISO_FORMAT),
                'enddt' => $end->format(self::ISO_FORMAT),
                'body' => $details,
                'location' => $this->location($event, $user),
            ]),
            'ics' => $this->routing->generate('event_calendar', ['slug' => $event->getSlug()]),
        ];
    }

    public function ics(Event $event, ?User $user): string
    {
        $host = (string) parse_url($this->url($event), PHP_URL_HOST);
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//' . $this->website->name() . '//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-' . $event->getId() . '@' . $host,
            'DTSTAMP:' . $this->utc(new DateTimeImmutable())->format(self::UTC_FORMAT),
            'DTSTART:' . $this->utc($event->getStartsAt())->format(self::UTC_FORMAT),
            'DTEND:' . $this->utc($event->getEndsAt() ?? $event->getStartsAt())->format(self::UTC_FORMAT),
            'SUMMARY:' . $this->escape($event->getTitle()),
            'DESCRIPTION:' . $this->escape($this->details($event, $user)),
            'LOCATION:' . $this->escape($this->location($event, $user)),
            'URL:' . $this->url($event),
            'STATUS:' . ($event->isCancelled() ? 'CANCELLED' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map($this->fold(...), $lines)) . "\r\n";
    }

    public function filename(Event $event): string
    {
        return $event->getSlug() . '.ics';
    }

    private function location(Event $event, ?User $user): string
    {
        $precise = $event->isAddressVisible() || $this->holds($event, $user);

        return implode(', ', array_filter([
            $precise ? $event->getVenueName() : null,
            $precise && $event->getPostalAddress() !== '' ? $event->getPostalAddress() : $event->getCityName(),
            GeoHelper::countryName($event->getCountryCode(), $this->translator->getLocale()),
        ]));
    }

    private function holds(Event $event, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $event->getOrganizer()?->getId() === $user->getId()
            || $this->reservations->findHeldByUser($event, $user)?->isConfirmed() === true;
    }

    private function details(Event $event, ?User $user): string
    {
        $description = trim(preg_replace('/\s+/u', ' ', $event->getDescription()) ?? '');

        if (mb_strlen($description) > self::DESCRIPTION_LENGTH) {
            $description = rtrim(mb_substr($description, 0, self::DESCRIPTION_LENGTH)) . '…';
        }

        return trim($description . "\n\n" . $this->url($event));
    }

    private function url(Event $event): string
    {
        return $this->routing->generate('event_show', ['slug' => $event->getSlug()], true);
    }

    private function utc(?DateTimeInterface $date): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($date ?? new DateTimeImmutable())->setTimezone(new DateTimeZone('UTC'));
    }

    private function escape(string $value): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], $value);
    }

    private function fold(string $line): string
    {
        $parts = [];

        while (strlen($line) > self::LINE_LENGTH) {
            $cut = self::LINE_LENGTH;

            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }

            $parts[] = substr($line, 0, $cut);
            $line = ' ' . substr($line, $cut);
        }

        $parts[] = $line;

        return implode("\r\n", $parts);
    }
}
