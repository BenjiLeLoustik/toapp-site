<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\User;
use App\Event\Calendar\EventCalendar;
use App\Repository\EventRepository;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class EventCalendarController extends BaseController
{
    #[Route('/events/{slug}/calendar.ics', name: 'event_calendar', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function download(string $slug): Response
    {
        $user = $this->getUser();
        $user = $user instanceof User ? $user : null;
        $event = $this->get(EventRepository::class)->findOneBySlug($slug);

        if ($event === null || !$event->isVisibleTo($user) || $event->getStartsAt() === null) {
            throw new NotFoundException('event.not_found');
        }

        $calendar = $this->get(EventCalendar::class);

        return new Response($calendar->ics($event, $user), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $calendar->filename($event) . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
