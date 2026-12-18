<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\EventReservationParticipant;
use App\Entity\User;
use App\Event\Enum\EventReservationStatus;
use App\Event\Enum\EventStatus;
use App\Helper\StringHelper;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EventReservationRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = EventReservation::class;

    public function findOneByReferenceForUser(string $reference, User $user): ?EventReservation
    {
        return $this->findOneBy([
            'reference' => strtoupper($reference),
            'user' => $user,
        ]);
    }

    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.event', 'e')
            ->addSelect('e')
            ->leftJoin('e.city', 'city')
            ->addSelect('city')
            ->leftJoin('r.participants', 'p')
            ->addSelect('p')
            ->where('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('e.startsAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->addOrderBy('p.id', 'ASC')
            ->getResult();
    }

    public function findToRemind(DateTimeImmutable $now, DateTimeImmutable $until, DateTimeImmutable $confirmedBefore, int $limit): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.id AS id')
            ->join('r.event', 'e')
            ->where('r.status = :confirmed')
            ->andWhere('r.remindedAt IS NULL')
            ->andWhere('r.confirmedAt <= :confirmedBefore')
            ->andWhere('e.status = :published')
            ->andWhere('e.deletedAt IS NULL')
            ->andWhere('e.startsAt > :now')
            ->andWhere('e.startsAt <= :until')
            ->setParameter('confirmed', EventReservationStatus::Confirmed->value)
            ->setParameter('confirmedBefore', $confirmedBefore)
            ->setParameter('published', EventStatus::Published->value)
            ->setParameter('now', $now)
            ->setParameter('until', $until)
            ->orderBy('e.startsAt')
            ->setMaxResults($limit)
            ->getScalarResult();
        $ids = array_map('intval', array_column($rows, 'id'));

        return $ids === [] ? [] : $this->findBy(['id' => $ids]);
    }

    public function findToReview(DateTimeImmutable $now, DateTimeImmutable $since, int $limit): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.id AS id')
            ->join('r.event', 'e')
            ->join('r.participants', 'p')
            ->where('r.status = :confirmed')
            ->andWhere('r.reviewRequestedAt IS NULL')
            ->andWhere('p.checkedInAt IS NOT NULL')
            ->andWhere('e.status = :published')
            ->andWhere('e.deletedAt IS NULL')
            ->andWhere('e.organizer <> r.user')
            ->andWhere('e.endsAt < :now')
            ->andWhere('e.endsAt >= :since')
            ->setParameter('confirmed', EventReservationStatus::Confirmed->value)
            ->setParameter('published', EventStatus::Published->value)
            ->setParameter('now', $now)
            ->setParameter('since', $since)
            ->groupBy('r.id')
            ->setMaxResults($limit)
            ->getScalarResult();
        $ids = array_map('intval', array_column($rows, 'id'));

        return $ids === [] ? [] : $this->findBy(['id' => $ids]);
    }

    public function findHeldByUser(Event $event, User $user): ?EventReservation
    {
        return $this->findOneBy([
            'event' => $event,
            'user' => $user,
            'status' => EventReservationStatus::holdingPlaces(),
        ]);
    }

    public function createSearchQuery(string $query, ?EventReservationStatus $status): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.event', 'e')
            ->addSelect('e')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->orderBy('r.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('r.reference LIKE :query OR e.title LIKE :query OR u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('r.status = :status')
                ->setParameter('status', $status->value);
        }

        return $queryBuilder;
    }

    public function findOneByReferenceForEvent(string $reference, Event $event): ?EventReservation
    {
        return $this->findOneBy([
            'reference' => strtoupper($reference),
            'event' => $event,
        ]);
    }

    public function findByEvent(Event $event): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->leftJoin('r.participants', 'p')
            ->addSelect('p')
            ->where('r.event = :event')
            ->setParameter('event', $event)
            ->orderBy('r.createdAt', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getResult();
    }

    public function countByOrganizer(User $user): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.event AS eventId', 'r.status AS state', 'COUNT(DISTINCT r.id) AS reservations', 'COUNT(p.id) AS participants')
            ->join('r.event', 'e')
            ->leftJoin('r.participants', 'p')
            ->where('e.organizer = :organizer')
            ->setParameter('organizer', $user)
            ->groupBy('r.event', 'r.status')
            ->getScalarResult();

        $counts = [];

        foreach ($rows as $row) {
            $id = (int) $row['eventId'];
            $status = EventReservationStatus::from($row['state']);
            $counts[$id] ??= ['held' => 0, 'pending' => 0];

            if ($status->holdsPlaces()) {
                $counts[$id]['held'] += (int) $row['participants'];
            }

            if ($status === EventReservationStatus::Pending) {
                $counts[$id]['pending'] += (int) $row['reservations'];
            }
        }

        return $counts;
    }

    public function referenceExists(string $reference): bool
    {
        return $this->findOneBy(['reference' => $reference]) !== null;
    }

    public function countHeldPlaces(Event $event): int
    {
        return (int) $this->getOrm()->createQueryBuilder()
            ->select('COUNT(p.id) AS total')
            ->from(EventReservationParticipant::class, 'p')
            ->join('p.reservation', 'r')
            ->where('r.event = :event')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('event', $event)
            ->setParameter('statuses', array_map(
                static fn (EventReservationStatus $status): string => $status->value,
                EventReservationStatus::holdingPlaces()
            ))
            ->getSingleScalarResult();
    }

    public function countCreatedByDay(DateTimeImmutable $since): array
    {
        return $this->countByDay($this->createQueryBuilder('r'), 'r.createdAt', 'r.id', $since);
    }

    public function countPlacesByDay(DateTimeImmutable $since): array
    {
        return $this->countByDay($this->createPlacesQueryBuilder(), 'r.createdAt', 'p.id', $since);
    }

    public function countPlaces(): int
    {
        return (int) $this->createPlacesQueryBuilder()->select('COUNT(p.id) AS total')->getSingleScalarResult();
    }

    public function countByStatus(DateTimeImmutable $since): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.status AS state', 'COUNT(r.id) AS total')
            ->where('r.createdAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('r.status')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'state'));
    }

    public function findTopEvents(DateTimeImmutable $since, int $limit): array
    {
        return $this->createPlacesQueryBuilder()
            ->select('e.id AS id', 'e.title AS name', 'COUNT(p.id) AS total')
            ->join('r.event', 'e')
            ->andWhere('r.createdAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('e.id', 'e.title')
            ->orderBy('total', 'DESC')
            ->addOrderBy('e.title')
            ->setMaxResults($limit)
            ->getScalarResult();
    }

    public function findTopCities(DateTimeImmutable $since, int $limit): array
    {
        return $this->createPlacesQueryBuilder()
            ->select('c.id AS id', 'c.name AS name', 'COUNT(p.id) AS total')
            ->join('r.event', 'e')
            ->join('e.city', 'c')
            ->andWhere('r.createdAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('c.id', 'c.name')
            ->orderBy('total', 'DESC')
            ->addOrderBy('c.name')
            ->setMaxResults($limit)
            ->getScalarResult();
    }

    private function createPlacesQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->join('r.participants', 'p')
            ->where('r.status IN (:statuses)')
            ->setParameter('statuses', array_map(
                static fn (EventReservationStatus $status): string => $status->value,
                EventReservationStatus::holdingPlaces()
            ));
    }
}
