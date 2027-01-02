<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventFavorite;
use App\Entity\User;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventFavoriteRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = EventFavorite::class;

    public function findOneFor(User $user, Event $event): ?EventFavorite
    {
        return $this->findOneBy(['user' => $user, 'event' => $event]);
    }

    public function findEventIds(User $user): array
    {
        return array_map('intval', $this->getOrm()->getConnection()->fetchFirstColumn(
            'SELECT event_id FROM event_favorite WHERE user_id = ?',
            [$user->getId()],
        ));
    }

    public function countByDayForEvents(array $ids, DateTimeImmutable $since): array
    {
        return $ids === [] ? [] : $this->countByDay(
            $this->createQueryBuilder('f')->where('f.event IN (:events)')->setParameter('events', $ids),
            'f.createdAt',
            'f.id',
            $since,
        );
    }

    public function countByEvent(array $ids, DateTimeImmutable $since): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('f')
            ->select('f.event AS event', 'COUNT(f.id) AS total')
            ->where('f.event IN (:events)')
            ->andWhere('f.createdAt >= :since')
            ->setParameter('events', $ids)
            ->setParameter('since', $since)
            ->groupBy('f.event')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'event'));
    }

    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->innerJoin('f.event', 'e')
            ->addSelect('e')
            ->where('f.user = :user')
            ->andWhere('e.deletedAt IS NULL')
            ->setParameter('user', $user)
            ->orderBy('e.startsAt', 'ASC')
            ->getResult();
    }
}
