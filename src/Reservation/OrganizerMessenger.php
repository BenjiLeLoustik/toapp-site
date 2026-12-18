<?php

declare(strict_types=1);

namespace App\Reservation;

use App\Entity\EventReservation;
use App\Notification\NotificationManager;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Api\RateLimiter\RateLimiterFactory;

class OrganizerMessenger
{
    private const LIMITER = 'organizer_message';

    public function __construct(
        private RateLimiterFactory $limiters,
        private NotificationManager $notifications,
    ) {
    }

    public function isReachable(EventReservation $reservation): bool
    {
        $organizer = $reservation->getEvent()->getOrganizer();

        return $organizer !== null
            && !$organizer->isBlocked()
            && $organizer->getId() !== $reservation->getUser()->getId();
    }

    public function send(EventReservation $reservation, string $content): void
    {
        if (!$this->isReachable($reservation)) {
            throw new BadRequestException('reservation.organizer_unreachable');
        }

        if (!$this->limiters->create(self::LIMITER, (string) $reservation->getUser()->getId())->consume(1)->isAccepted()) {
            throw new BadRequestException('reservation.too_many_messages');
        }

        if (!$this->notifications->organizerMessage($reservation, trim($content))) {
            throw new RuntimeException('reservation.message_not_sent');
        }
    }
}
