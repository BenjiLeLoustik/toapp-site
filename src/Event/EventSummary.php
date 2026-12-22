<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\EventReservation;
use App\Event\Enum\EventReservationStatus;

class EventSummary
{
    public int $held = 0;

    public int $pending = 0;

    public int $amount = 0;

    public int $tikos = 0;

    public int $expected = 0;

    public int $checkedIn = 0;

    public array $tickets = [];

    public function __construct(array $reservations)
    {
        foreach ($reservations as $reservation) {
            $this->add($reservation);
        }
    }

    private function add(EventReservation $reservation): void
    {
        $status = $reservation->getStatus();

        if (!$status->holdsPlaces()) {
            return;
        }

        $confirmed = $status === EventReservationStatus::Confirmed;
        $this->pending += $confirmed ? 0 : 1;
        $this->amount += $confirmed ? $reservation->getTotal() : 0;
        $this->tikos += $confirmed && !$reservation->isRefunded() ? $reservation->getTikoTotal() : 0;

        foreach ($reservation->getParticipants() as $participant) {
            $ticket = $participant->getTicket()?->getId();
            $this->held++;

            if ($ticket !== null) {
                $this->tickets[$ticket] = ($this->tickets[$ticket] ?? 0) + 1;
            }

            if ($confirmed) {
                $this->expected++;
                $this->checkedIn += $participant->isCheckedIn() ? 1 : 0;
            }
        }
    }
}
