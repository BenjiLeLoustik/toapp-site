<?php

declare(strict_types=1);

namespace App\Provider\Request\Enum;

enum ServiceRequestEntryType: string
{
    case Created = 'created';
    case Message = 'message';
    case Offer = 'offer';
    case Accepted = 'accepted';
    case Refused = 'refused';
    case Withdrawn = 'withdrawn';
    case Cancelled = 'cancelled';
    case CancelledByTeam = 'cancelled_by_team';
    case EventCancelled = 'event_cancelled';
    case EventChanged = 'event_changed';
    case Reopened = 'reopened';
    case AccountClosed = 'account_closed';

    public function isConversation(): bool
    {
        return in_array($this, [self::Created, self::Message, self::Offer], true);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Created => 'send',
            self::Message => 'message-circle',
            self::Offer => 'hand-coins',
            self::Accepted => 'circle-check',
            self::Refused => 'circle-x',
            self::Withdrawn => 'undo-2',
            self::Cancelled, self::CancelledByTeam => 'ban',
            self::EventCancelled => 'calendar-x',
            self::EventChanged => 'calendar-clock',
            self::Reopened => 'rotate-ccw',
            self::AccountClosed => 'user-x',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Accepted => 'success',
            self::Refused, self::Withdrawn, self::Cancelled, self::CancelledByTeam, self::EventCancelled, self::AccountClosed => 'danger',
            self::EventChanged, self::Reopened => 'warning',
            self::Created, self::Message, self::Offer => 'info',
        };
    }
}
