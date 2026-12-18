<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\Event;
use App\Notification\NotificationManager;
use App\Shared\Exception\RuntimeException;

class EventCanceller
{
    public function __construct(
        private EventManager $events,
        private NotificationManager $notifications,
    ) {
    }

    public function cancel(Event $event, bool $byTeam = false): void
    {
        $this->events->cancel($event);
        $failed = $this->notifications->eventCancelled($event, $byTeam);

        if ($failed !== []) {
            throw new RuntimeException('event.cancellation_not_sent', [
                'emails' => implode(', ', $failed),
            ]);
        }
    }
}
