<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventReservationParticipant;
use App\Event\Enum\EventReservationStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventReservationParticipantRepository extends AbstractRepository
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    protected string $entityClass = EventReservationParticipant::class;

    public function countAttendance(Event $event): array
    {
        $row = $this->createQueryBuilder('p')
            ->select('COUNT(p.id) AS expected', 'COUNT(p.checkedInAt) AS entered')
            ->join('p.reservation', 'r')
            ->where('r.event = :event')
            ->andWhere('r.status = :status')
            ->setParameter('event', $event)
            ->setParameter('status', EventReservationStatus::Confirmed->value)
            ->getScalarResult()[0] ?? [];

        return [
            'checkedIn' => (int) ($row['entered'] ?? 0),
            'expected' => (int) ($row['expected'] ?? 0),
        ];
    }

    public function findLastCheckedIn(Event $event, int $limit): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.reservation', 'r')
            ->where('r.event = :event')
            ->andWhere('r.status = :status')
            ->andWhere('p.checkedInAt IS NOT NULL')
            ->setParameter('event', $event)
            ->setParameter('status', EventReservationStatus::Confirmed->value)
            ->orderBy('p.checkedInAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function checkIn(EventReservationParticipant $participant): bool
    {
        return $this->orm->getConnection()->executeStatement(
            'UPDATE `event_reservation_participant` SET `checked_in_at` = :now WHERE `id` = :id AND `checked_in_at` IS NULL',
            ['now' => (new DateTimeImmutable())->format(self::DATE_FORMAT), 'id' => $participant->getId()]
        ) > 0;
    }

    public function checkOut(EventReservationParticipant $participant): void
    {
        $this->orm->getConnection()->executeStatement(
            'UPDATE `event_reservation_participant` SET `checked_in_at` = NULL WHERE `id` = :id',
            ['id' => $participant->getId()]
        );
    }

    public function checkedInAt(EventReservationParticipant $participant): ?DateTimeImmutable
    {
        $date = $this->orm->getConnection()->fetchOne(
            'SELECT `checked_in_at` FROM `event_reservation_participant` WHERE `id` = :id',
            ['id' => $participant->getId()]
        );

        return is_string($date) ? new DateTimeImmutable($date) : null;
    }
}
