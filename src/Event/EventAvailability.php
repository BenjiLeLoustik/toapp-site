<?php

namespace App\Event;

use App\Entity\Event;
use App\Repository\EventReservationRepository;

class EventAvailability
{
    public function __construct(
        private EventReservationRepository $reservations,
    ) {
    }

    public function remaining(Event $event): ?int
    {
        $capacity = $event->getCapacity();

        return $capacity === null ? null : max(0, $capacity - $this->reservations->countHeldPlaces($event));
    }

    public function participantLimit(Event $event): int
    {
        $max = $event->getMaxPerReservation();

        return min($max, $this->remaining($event) ?? $max);
    }

    public function isBookable(Event $event): bool
    {
        return $event->isPublished() && !$event->isPast() && $this->participantLimit($event) > 0;
    }
}