<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventWaitlist;
use App\Entity\User;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventWaitlistRepository extends AbstractRepository
{
    protected string $entityClass = EventWaitlist::class;

    public function findOneFor(User $user, Event $event): ?EventWaitlist
    {
        return $this->findOneBy(['user' => $user, 'event' => $event]);
    }

    public function findByEvent(Event $event): array
    {
        return $this->createQueryBuilder('w')
            ->innerJoin('w.user', 'u')
            ->addSelect('u')
            ->where('w.event = :event')
            ->setParameter('event', $event)
            ->orderBy('w.createdAt', 'ASC')
            ->addOrderBy('w.id', 'ASC')
            ->getResult();
    }

    public function position(EventWaitlist $entry): int
    {
        return (int) $this->getOrm()->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM event_waitlist WHERE event_id = ? AND (created_at < ? OR (created_at = ? AND id <= ?))',
            [$entry->getEvent()->getId(), $this->date($entry->getCreatedAt()), $this->date($entry->getCreatedAt()), $entry->getId()],
        );
    }

    public function countByEvent(Event $event): int
    {
        return $this->count(['event' => $event]);
    }

    public function findEventIds(): array
    {
        return array_map('intval', $this->getOrm()->getConnection()->fetchFirstColumn(
            'SELECT DISTINCT event_id FROM event_waitlist',
        ));
    }

    public function removeFor(User $user, Event $event): void
    {
        $entry = $this->findOneFor($user, $event);

        if ($entry !== null) {
            $this->delete($entry, true);
        }
    }

    private function date(?DateTimeImmutable $date): string
    {
        return ($date ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
    }
}
