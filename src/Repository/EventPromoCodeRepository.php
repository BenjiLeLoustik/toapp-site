<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventPromoCode;
use App\Entity\EventReservation;
use App\Event\Enum\EventReservationStatus;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EventPromoCodeRepository extends AbstractRepository
{
    protected string $entityClass = EventPromoCode::class;

    public function findUsable(Event $event): array
    {
        return $this->createUsableQueryBuilder($event)
            ->orderBy('c.code')
            ->addOrderBy('c.id')
            ->getResult();
    }

    public function findOneUsable(Event $event, string $code): ?EventPromoCode
    {
        $codes = $this->createUsableQueryBuilder($event)
            ->andWhere('c.code = :code')
            ->setParameter('code', EventPromoCode::normalize($code))
            ->getResult();

        foreach ($codes as $promoCode) {
            if ($promoCode->getEvent()?->getId() === $event->getId()) {
                return $promoCode;
            }
        }

        return $codes[0] ?? null;
    }

    public function countUses(array $codes): array
    {
        $ids = array_map(static fn (EventPromoCode $code): ?int => $code->getId(), $codes);

        if ($ids === []) {
            return [];
        }

        $rows = $this->getOrm()->createQueryBuilder()
            ->select('r.promoCode AS promo', 'COUNT(r.id) AS total')
            ->from(EventReservation::class, 'r')
            ->where('r.promoCode IN (:codes)')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('codes', $ids)
            ->setParameter('statuses', array_map(
                static fn (EventReservationStatus $status): string => $status->value,
                EventReservationStatus::holdingPlaces(),
            ))
            ->groupBy('r.promoCode')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'promo'));
    }

    public function lock(EventPromoCode $code): void
    {
        $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `event_promo_code` WHERE `id` = :id FOR UPDATE',
            ['id' => $code->getId()],
        );
    }

    private function createUsableQueryBuilder(Event $event): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->join('c.event', 'e')
            ->addSelect('e')
            ->setParameter('event', $event->getId());

        if ($event->getSeries() === null) {
            return $queryBuilder->where('c.event = :event');
        }

        return $queryBuilder
            ->where('(c.event = :event OR (c.allDates = :allDates AND e.series = :series))')
            ->setParameter('allDates', true)
            ->setParameter('series', $event->getSeries()->getId());
    }
}
