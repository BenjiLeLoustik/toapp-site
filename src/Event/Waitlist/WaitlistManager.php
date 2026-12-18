<?php

declare(strict_types=1);

namespace App\Event\Waitlist;

use App\Entity\Event;
use App\Entity\EventWaitlist;
use App\Entity\User;
use App\Event\EventAvailability;
use App\Event\Invitation\InvitationManager;
use App\Notification\NotificationManager;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\EventWaitlistRepository;
use App\Shared\Exception\BadRequestException;
use DateTimeImmutable;

class WaitlistManager
{
    private const NOTICE_DELAY = '-24 hours';

    public function __construct(
        private EventWaitlistRepository $entries,
        private EventReservationRepository $reservations,
        private EventRepository $events,
        private EventAvailability $availability,
        private InvitationManager $invitations,
        private NotificationManager $notifications,
    ) {
    }

    public function status(Event $event, ?User $user): array
    {
        $entry = $user === null ? null : $this->entries->findOneFor($user, $event);

        return [
            'open' => $this->isOpen($event),
            'joined' => $entry !== null,
            'position' => $entry === null ? null : $this->entries->position($entry),
            'count' => $this->entries->countByEvent($event),
        ];
    }

    public function isOpen(Event $event): bool
    {
        return $event->isPublished() && !$event->isPast() && !$event->isDeleted()
            && $event->getCapacity() !== null && !$this->availability->isBookable($event);
    }

    public function join(Event $event, User $user): void
    {
        if (!$this->isOpen($event) || !$this->invitations->isAllowed($event, $user)) {
            throw new BadRequestException('waitlist.unavailable');
        }

        if ($event->isOrganizedBy($user)) {
            throw new BadRequestException('waitlist.own_event');
        }

        if ($this->reservations->findHeldByUser($event, $user) !== null) {
            throw new BadRequestException('waitlist.already_booked');
        }

        if ($this->entries->findOneFor($user, $event) === null) {
            $this->entries->save(new EventWaitlist($user, $event), true);
        }
    }

    public function leave(Event $event, User $user): void
    {
        $this->entries->removeFor($user, $event);
    }

    public function booked(Event $event, User $user): void
    {
        $this->entries->removeFor($user, $event);
    }

    public function release(Event $event): int
    {
        if (!$event->isPublished() || $event->isPast() || $event->isDeleted() || !$this->availability->isBookable($event)) {
            return 0;
        }

        $remaining = $this->availability->remaining($event);
        $recent = new DateTimeImmutable(self::NOTICE_DELAY);
        $waiting = [];
        $pending = 0;

        foreach ($this->entries->findByEvent($event) as $entry) {
            $notified = $entry->getNotifiedAt();

            if ($notified === null) {
                $waiting[] = $entry;
            } elseif ($notified > $recent) {
                $pending++;
            }
        }

        $quota = $remaining === null ? count($waiting) : max(0, $remaining - $pending);
        $sent = 0;

        foreach (array_slice($waiting, 0, $quota) as $entry) {
            $this->entries->save($entry->markNotified(), true);
            $this->notifications->waitlistAvailable($entry);
            $sent++;
        }

        return $sent;
    }

    public function releaseAll(): int
    {
        $sent = 0;

        foreach ($this->entries->findEventIds() as $id) {
            $event = $this->events->find($id);

            if ($event !== null) {
                $sent += $this->release($event);
            }
        }

        return $sent;
    }
}
