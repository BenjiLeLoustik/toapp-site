<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\Event;
use App\Entity\User;
use App\Event\Enum\EventStatus;
use App\Event\Waitlist\WaitlistManager;
use App\Notification\NotificationManager;
use App\Profile\FollowManager;
use App\Provider\Request\ServiceRequestManager;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Reservation\ReservationPayments;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Request\UploadedFile;

class EventManager
{
    public function __construct(
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private EventEditor $editor,
        private EventDuplicator $duplicator,
        private NotificationManager $notifications,
        private WaitlistManager $waitlist,
        private FollowManager $follows,
        private ServiceRequestManager $serviceRequests,
        private ReservationPayments $payments,
    ) {
    }

    public function find(string $slug, User $user): Event
    {
        $event = $this->events->findOneBySlug($slug);

        if ($event === null || $event->getOrganizer()?->getId() !== $user->getId()) {
            throw new NotFoundException('event.not_found');
        }

        return $event;
    }

    public function get(int $id): Event
    {
        return $this->events->findOneBy(['id' => $id, 'deletedAt' => null]) ?? throw new NotFoundException('event.not_found');
    }

    public function overview(User $user): array
    {
        $counts = $this->reservations->countByOrganizer($user);

        return array_map(function (Event $event) use ($counts): array {
            $held = $counts[$event->getId()]['held'] ?? 0;

            return [
                'event' => $event,
                'held' => $held,
                'pending' => $counts[$event->getId()]['pending'] ?? 0,
                'deletable' => $this->isDeletable($event, $held),
            ];
        }, $this->events->findByOrganizer($user));
    }

    public function update(Event $event, int $step, array $data, ?UploadedFile $cover = null): array
    {
        $previousCover = $event->getCoverPath();
        $previousStart = $event->getStartsAt();
        $previousEnd = $event->getEndsAt();
        $previousPlace = $this->place($event);
        $announced = $event->getPublishedAt() !== null;

        if ($cover !== null) {
            $data['cover'] = $this->editor->storeCover($cover);
        }

        $this->editor->apply($event, $step, $data);
        $this->events->save($event, true);
        $this->waitlist->release($event);

        if (!$announced && $event->getPublishedAt() !== null) {
            $this->follows->announce($event);
        }

        if ($event->getCoverPath() !== $previousCover) {
            $this->editor->removeCover($previousCover);
        }

        $moved = $this->place($event) !== $previousPlace;
        $rescheduled = $event->getStartsAt() != $previousStart || $event->getEndsAt() != $previousEnd;

        if ($moved || $rescheduled) {
            $this->serviceRequests->eventChanged($event, $rescheduled);
        }

        if ((!$moved && !$rescheduled) || !$event->isPublished() || $event->isPast()) {
            return [];
        }

        return $this->notifications->eventUpdated($event, $rescheduled, $moved);
    }

    public function duplicate(Event $event): Event
    {
        $copy = $this->duplicator->copy($event);
        $this->events->save($copy, true);

        return $copy;
    }

    public function cancel(Event $event): void
    {
        if (!$this->canCancel($event)) {
            throw new BadRequestException('event.not_cancellable');
        }

        $this->events->save($event->setStatus(EventStatus::Cancelled), true);
        $this->payments->refundEvent($event);
        $this->serviceRequests->eventCancelled($event);
    }

    public function delete(Event $event): void
    {
        if (!$this->canDelete($event)) {
            throw new BadRequestException('event.has_reservations');
        }

        $this->serviceRequests->eventCancelled($event);

        if ($this->reservations->count(['event' => $event]) > 0) {
            $this->events->save($event->softDelete(), true);

            return;
        }

        $cover = $event->getCoverPath();
        $this->events->delete($event, true);
        $this->editor->removeCover($cover);
    }

    public function canDelete(Event $event): bool
    {
        return $this->isDeletable($event, $this->reservations->countHeldPlaces($event));
    }

    public function canCancel(Event $event): bool
    {
        return $event->isPublished() && !$event->isPast();
    }

    private function place(Event $event): string
    {
        return $event->getVenueName() . '|' . $event->getPostalAddress() . '|' . $event->getCountryCode();
    }

    private function isDeletable(Event $event, int $held): bool
    {
        return $held === 0 || $event->isCancelled() || $event->isPast();
    }
}
