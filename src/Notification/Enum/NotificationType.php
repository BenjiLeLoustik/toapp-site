<?php

declare(strict_types=1);

namespace App\Notification\Enum;

enum NotificationType: string
{
    case NewReservation = 'new_reservation';
    case ReservationCancelled = 'reservation_cancelled';
    case ReservationRefused = 'reservation_refused';
    case NewReview = 'new_review';
    case ReviewRequest = 'review_request';
    case FollowedEvent = 'followed_event';
    case EventAlert = 'event_alert';
}
