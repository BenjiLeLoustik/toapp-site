<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventReport;
use App\Entity\User;
use App\Event\Report\Enum\ReportDecision;
use App\Event\Report\Enum\ReportStatus;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EventReportRepository extends AbstractRepository
{
    protected string $entityClass = EventReport::class;

    public function createSearchQuery(string $query, ?ReportStatus $status): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->leftJoin('r.event', 'event')
            ->addSelect('event')
            ->leftJoin('r.reporter', 'reporter')
            ->addSelect('reporter')
            ->orderBy('r.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('r.eventTitle LIKE :query OR event.title LIKE :query OR r.email LIKE :query OR CONCAT(reporter.firstName, \' \', reporter.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('r.status = :status')
                ->setParameter('status', $status->value);
        }

        return $queryBuilder;
    }

    public function findByEvent(Event $event): array
    {
        return $this->findBy(['event' => $event], ['id' => 'DESC']);
    }

    public function findOpen(int $limit): array
    {
        return $this->findBy(['status' => [ReportStatus::Pending, ReportStatus::InProgress]], ['id' => 'DESC'], $limit);
    }

    public function findOthersOpen(EventReport $report): array
    {
        if ($report->getEvent() === null) {
            return [];
        }

        return array_values(array_filter(
            $this->findByEvent($report->getEvent()),
            static fn (EventReport $other): bool => !$other->isClosed() && $other->getId() !== $report->getId(),
        ));
    }

    public function hasOpen(Event $event, User $reporter): bool
    {
        return $this->count([
            'event' => $event,
            'reporter' => $reporter,
            'status' => [ReportStatus::Pending, ReportStatus::InProgress],
        ]) > 0;
    }

    public function countPending(): int
    {
        return $this->count(['status' => ReportStatus::Pending]);
    }

    public function countSince(string $sourceHash, DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id) AS total')
            ->where('r.sourceHash = :hash')
            ->andWhere('r.createdAt >= :since')
            ->setParameter('hash', $sourceHash)
            ->setParameter('since', $since)
            ->getSingleScalarResult();
    }

    public function countSentBy(User $reporter): array
    {
        return [
            'total' => $this->count(['reporter' => $reporter]),
            'dismissed' => $this->count(['reporter' => $reporter, 'decision' => ReportDecision::Dismissed]),
        ];
    }

    public function countReceivedBy(User $organizer): array
    {
        return [
            'total' => $this->count(['organizer' => $organizer]),
            'founded' => $this->count([
                'organizer' => $organizer,
                'decision' => array_values(array_filter(
                    ReportDecision::cases(),
                    static fn (ReportDecision $decision): bool => $decision->concernsOrganizer(),
                )),
            ]),
        ];
    }
}
