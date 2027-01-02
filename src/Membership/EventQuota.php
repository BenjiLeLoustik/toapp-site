<?php

declare(strict_types=1);

namespace App\Membership;

use App\Entity\Event;
use App\Entity\User;
use App\Repository\EventRepository;
use DateTimeImmutable;

class EventQuota
{
    private const MONTH_START = 'first day of this month midnight';

    public function __construct(
        private MembershipPlans $plans,
        private EventRepository $events,
    ) {
    }

    public function usage(User $user): array
    {
        $limit = $this->plans->current($user)->getEventLimit();
        $used = $this->events->countPublishedSince($user, new DateTimeImmutable(self::MONTH_START));

        return [
            'used' => $used,
            'limit' => $limit,
            'left' => $limit === null ? null : max(0, $limit - $used),
        ];
    }

    public function allows(User $user, ?Event $event = null): bool
    {
        if ($event?->getPublishedAt() !== null || ($event?->getSeries() !== null && $this->events->isSeriesPublished($event->getSeries()))) {
            return true;
        }

        return $this->usage($user)['left'] !== 0;
    }
}
