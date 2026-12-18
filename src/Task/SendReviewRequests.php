<?php

declare(strict_types=1);

namespace App\Task;

use App\Notification\NotificationManager;
use App\Repository\EventReservationRepository;
use DateTimeImmutable;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '5,35 * * * *',
    name: 'event:review-requests',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Invite the participants who came to review a finished event',
)]
class SendReviewRequests
{
    private const RECENT = '-7 days';

    private const BATCH = 200;

    public function __construct(
        private EventReservationRepository $reservations,
        private NotificationManager $notifications,
    ) {
    }

    public function __invoke(): void
    {
        foreach ($this->reservations->findToReview(new DateTimeImmutable(), new DateTimeImmutable(self::RECENT), self::BATCH) as $reservation) {
            $this->reservations->save($reservation->markReviewRequested(), true);
            $this->notifications->reviewRequested($reservation);
        }
    }
}
