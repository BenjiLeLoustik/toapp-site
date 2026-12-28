<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\Event;
use App\Entity\EventOption;
use App\Entity\EventTicket;
use App\Event\Enum\EventStatus;
use App\Helper\StringHelper;
use DateTimeImmutable;

class EventDuplicator
{
    private const SHIFT = '+1 week';

    public function __construct(
        private EventEditor $editor,
    ) {
    }

    public function copy(Event $event): Event
    {
        [$startsAt, $endsAt] = $this->nextDates($event);

        return $this->replicate($event, $startsAt, $endsAt)
            ->setCoverPath($this->editor->copyCover($event->getCoverPath()));
    }

    public function repeat(Event $event, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt, EventStatus $status): Event
    {
        $copy = $this->replicate($event, $startsAt, $endsAt)
            ->setSeries($event->getSeries())
            ->setCoverPath($event->getCoverPath())
            ->setStatus($status);

        return $copy->setSlug(sprintf('%s-%s', StringHelper::slug($event->getTitle()), $startsAt->format('Y-m-d')));
    }

    private function replicate(Event $event, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): Event
    {
        $copy = (new Event())
            ->setOrganizer($event->getOrganizer())
            ->setCategory($event->getCategory())
            ->setTitle($event->getTitle())
            ->setDescription($event->getDescription())
            ->setEstablishment($event->getHost())
            ->setMemoriesEnabled($event->hasMemories())
            ->setStartsAt($startsAt)
            ->setEndsAt($endsAt)
            ->setAccess($event->getAccess())
            ->setStatus(EventStatus::Draft)
            ->setCapacity($event->getCapacity())
            ->setMaxPerReservation($event->getMaxPerReservation())
            ->setMinimumAge($event->getMinimumAge())
            ->setCurrency($event->getCurrency())
            ->setPayment($event->getPayment())
            ->setVenueName($event->getVenueName())
            ->setAddress($event->getAddress())
            ->setAddressVisible($event->isAddressVisible())
            ->setPostalCode($event->getPostalCode())
            ->setCity($event->getCity())
            ->setRegion($event->getRegion())
            ->setNeeds($event->getNeedList())
            ->setCoordinates($event->getLatitude(), $event->getLongitude());

        foreach ($event->getTickets() as $ticket) {
            $copy->addTicket(
                (new EventTicket())
                    ->setName($ticket->getName())
                    ->setDescription($ticket->getDescription())
                    ->setPrice($ticket->getPrice())
                    ->setPosition($ticket->getPosition())
            );
        }

        foreach ($event->getOptions() as $option) {
            $copy->addOption(
                (new EventOption())
                    ->setName($option->getName())
                    ->setIcon($option->getIcon())
                    ->setDescription($option->getDescription())
                    ->setPrice($option->getPrice())
                    ->setPerParticipant($option->isPerParticipant())
                    ->setMaxQuantity($option->getMaxQuantity())
                    ->setPosition($option->getPosition())
            );
        }

        return $copy;
    }

    private function nextDates(Event $event): array
    {
        $startsAt = $event->getStartsAt();
        $endsAt = $event->getEndsAt();
        $now = new DateTimeImmutable();

        do {
            $startsAt = $startsAt->modify(self::SHIFT);
            $endsAt = $endsAt->modify(self::SHIFT);
        } while ($startsAt <= $now);

        return [$startsAt, $endsAt];
    }
}
