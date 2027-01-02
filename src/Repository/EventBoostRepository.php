<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventBoost;
use App\Event\Enum\BoostFormat;
use App\Helper\StringHelper;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EventBoostRepository extends AbstractRepository
{
    protected string $entityClass = EventBoost::class;

    public function findByEvent(Event $event): array
    {
        return $this->findBy(['event' => $event], ['id' => 'DESC']);
    }

    public function findUnfinished(Event $event, DateTimeImmutable $now, ?BoostFormat $format = null): array
    {
        $queryBuilder = $this->createQueryBuilder('b')
            ->where('b.event = :event')
            ->andWhere('b.stoppedAt IS NULL')
            ->andWhere('b.endsAt > :now')
            ->setParameter('event', $event)
            ->setParameter('now', $now);

        if ($format !== null) {
            $queryBuilder->andWhere('b.format = :format')->setParameter('format', $format->value);
        }

        return $queryBuilder->getResult();
    }

    public function createSearchQuery(string $query, ?BoostFormat $format = null): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')
            ->addSelect('u')
            ->leftJoin('b.event', 'e')
            ->addSelect('e')
            ->orderBy('b.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('b.reference LIKE :query OR b.eventTitle LIKE :query OR u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($format !== null) {
            $queryBuilder->andWhere('b.format = :format')->setParameter('format', $format->value);
        }

        return $queryBuilder;
    }

    public function summary(): array
    {
        $row = $this->createQueryBuilder('b')
            ->select('COUNT(b.id) AS boosts', 'SUM(b.amount) AS amount', 'SUM(b.refundedAmount) AS refunded')
            ->getScalarResult()[0] ?? [];

        return [
            'boosts' => (int) ($row['boosts'] ?? 0),
            'earned' => (int) ($row['amount'] ?? 0) - (int) ($row['refunded'] ?? 0),
            'refunded' => (int) ($row['refunded'] ?? 0),
        ];
    }
}
