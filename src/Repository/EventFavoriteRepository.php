<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventFavorite;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventFavoriteRepository extends AbstractRepository
{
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
