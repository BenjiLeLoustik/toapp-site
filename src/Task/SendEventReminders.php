<?php

declare(strict_types=1);

namespace App\Task;

use App\Notification\NotificationManager;
use App\Repository\EventReservationRepository;
use DateTimeImmutable;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/15 * * * *',
    name: 'event:reminders',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Remind the participants of the events of the next 24 hours',
)]
class SendEventReminders
{
    private const DELAY = '+24 hours';

    private const RECENT = '-6 hours';

    private const BATCH = 200;

    public function __construct(
        private EventReservationRepository $reservations,
        private NotificationManager $notifications,
    ) {
    }

    public function __invoke(): void
    {
        $reservations = $this->reservations->findToRemind(
            new DateTimeImmutable(),
            new DateTimeImmutable(self::DELAY),
            new DateTimeImmutable(self::RECENT),
            self::BATCH,
        );

        foreach ($reservations as $reservation) {
            $this->reservations->save($reservation->markReminded(), true);
            $this->notifications->eventReminder($reservation);
        }
    }
}
