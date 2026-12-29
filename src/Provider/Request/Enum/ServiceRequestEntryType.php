<?php

declare(strict_types=1);

namespace App\Provider\Request\Enum;

use App\Icon\Enum\Icon;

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

    public function icon(): Icon
    {
        return match ($this) {
            self::Created => Icon::Send,
            self::Message => Icon::MessageCircle,
            self::Offer => Icon::HandCoins,
            self::Accepted => Icon::CircleCheck,
            self::Refused => Icon::CircleX,
            self::Withdrawn => Icon::Undo2,
            self::Cancelled, self::CancelledByTeam => Icon::Ban,
            self::EventCancelled => Icon::CalendarX,
            self::EventChanged => Icon::CalendarClock,
            self::Reopened => Icon::RotateCcw,
            self::AccountClosed => Icon::UserX,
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
