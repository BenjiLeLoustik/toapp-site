<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\EventReservationParticipant;
use App\Entity\User;
use App\Event\Enum\EventPayment;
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

    public function lockPayment(EventReservation $reservation): ?array
    {
        return $this->orm->getConnection()->fetchAssociative(
            'SELECT `status`, `tiko_total`, `refunded_at`, `paid_out_at` FROM `event_reservation` WHERE `id` = :id FOR UPDATE',
            ['id' => $reservation->getId()],
        );
    }

    public function findPaidInTikos(Event $event): array
    {
        return $this->createUnsettledQueryBuilder()
            ->andWhere('r.event = :event')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('event', $event)
            ->setParameter('statuses', [EventReservationStatus::Pending->value, EventReservationStatus::Confirmed->value])
            ->orderBy('r.id')
            ->getResult();
    }

    public function findToRefund(DateTimeImmutable $now, int $limit): array
    {
        return $this->createUnsettledQueryBuilder()
            ->join('r.event', 'e')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('(e.status = :cancelled OR (r.status = :pending AND e.endsAt < :now))')
            ->setParameter('statuses', [EventReservationStatus::Pending->value, EventReservationStatus::Confirmed->value])
            ->setParameter('cancelled', EventStatus::Cancelled->value)
            ->setParameter('pending', EventReservationStatus::Pending->value)
            ->setParameter('now', $now)
            ->orderBy('r.id')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findEventsToPayOut(DateTimeImmutable $now, int $limit): array
    {
        $rows = $this->createUnsettledQueryBuilder()
            ->select('e.id AS id')
            ->join('r.event', 'e')
            ->andWhere('r.status = :confirmed')
            ->andWhere('e.status = :published')
            ->andWhere('e.endsAt < :now')
            ->setParameter('confirmed', EventReservationStatus::Confirmed->value)
            ->setParameter('published', EventStatus::Published->value)
            ->setParameter('now', $now)
            ->groupBy('e.id')
            ->setMaxResults($limit)
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'id'));
    }

    public function markPaidOut(Event $event): int
    {
        $connection = $this->orm->getConnection();
        $condition = '`event_id` = :event AND `status` = :status AND `payment` = :payment AND `tiko_total` > 0 AND `refunded_at` IS NULL AND `paid_out_at` IS NULL';
        $parameters = [
            'event' => $event->getId(),
            'status' => EventReservationStatus::Confirmed->value,
            'payment' => EventPayment::Tiko->value,
        ];
        $amounts = $connection->fetchFirstColumn('SELECT `tiko_total` FROM `event_reservation` WHERE ' . $condition . ' FOR UPDATE', $parameters);
        $connection->executeStatement(
            'UPDATE `event_reservation` SET `paid_out_at` = :date WHERE ' . $condition,
            ['date' => (new DateTimeImmutable())->format('Y-m-d H:i:s')] + $parameters,
        );

        return array_sum(array_map('intval', $amounts));
    }

    public function tikoSummary(Event $event): array
    {
        $row = $this->orm->getConnection()->fetchAssociative(
            'SELECT SUM(CASE WHEN `paid_out_at` IS NULL THEN `tiko_total` ELSE 0 END) AS held, SUM(CASE WHEN `paid_out_at` IS NULL THEN 0 ELSE `tiko_total` END) AS paid'
            . ' FROM `event_reservation` WHERE `event_id` = :event AND `status` = :status AND `refunded_at` IS NULL',
            ['event' => $event->getId(), 'status' => EventReservationStatus::Confirmed->value],
        );

        return ['held' => (int) ($row['held'] ?? 0), 'paid' => (int) ($row['paid'] ?? 0)];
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
        return $this->counts($this->createCountQueryBuilder()
            ->join('r.event', 'e')
            ->where('e.organizer = :organizer')
            ->setParameter('organizer', $user));
    }

    public function countByEvents(array $events): array
    {
        return $events === [] ? [] : $this->counts($this->createCountQueryBuilder()
            ->where('r.event IN (:events)')
            ->setParameter('events', array_map(static fn (Event $event): ?int => $event->getId(), $events)));
    }

    private function createCountQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->select('r.event AS eventId', 'r.status AS state', 'COUNT(DISTINCT r.id) AS reservations', 'COUNT(p.id) AS participants')
            ->leftJoin('r.participants', 'p');
    }

    private function counts(QueryBuilder $queryBuilder): array
    {
        $rows = $queryBuilder->groupBy('r.event', 'r.status')->getScalarResult();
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

    public function countPlacesByDayForEvents(array $ids, DateTimeImmutable $since): array
    {
        return $ids === [] ? [] : $this->countByDay(
            $this->createPlacesQueryBuilder()->andWhere('r.event IN (:events)')->setParameter('events', $ids),
            'r.createdAt',
            'p.id',
            $since,
        );
    }

    public function countPlacesByEvent(array $ids, DateTimeImmutable $since): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->createPlacesQueryBuilder()
            ->select('r.event AS event', 'COUNT(p.id) AS total')
            ->andWhere('r.event IN (:events)')
            ->andWhere('r.createdAt >= :since')
            ->setParameter('events', $ids)
            ->setParameter('since', $since)
            ->groupBy('r.event')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'event'));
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

    private function createUnsettledQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->where('r.payment = :payment')
            ->andWhere('r.tikoTotal > 0')
            ->andWhere('r.refundedAt IS NULL')
            ->andWhere('r.paidOutAt IS NULL')
            ->setParameter('payment', EventPayment::Tiko->value);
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
