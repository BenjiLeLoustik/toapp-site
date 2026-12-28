<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventCollaborator;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class EventCollaboratorRepository extends AbstractRepository
{
    protected string $entityClass = EventCollaborator::class;

    public function findByEvent(Event $event): array
    {
        return $this->createEventQueryBuilder($event)
            ->leftJoin('c.user', 'u')
            ->addSelect('u')
            ->orderBy('c.email')
            ->addOrderBy('c.id')
            ->getResult();
    }

    public function findAccepted(Event $event, ?User $user = null): array
    {
        $queryBuilder = $this->createEventQueryBuilder($event)
            ->innerJoin('c.user', 'u')
            ->addSelect('u')
            ->andWhere('c.acceptedAt IS NOT NULL');

        if ($user !== null) {
            $queryBuilder->andWhere('c.user = :user')->setParameter('user', $user);
        }

        return $queryBuilder->getResult();
    }

    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.event', 'e')
            ->addSelect('e')
            ->where('c.user = :user')
            ->andWhere('c.acceptedAt IS NOT NULL')
            ->setParameter('user', $user)
            ->getResult();
    }

    public function findOneByToken(string $token): ?EventCollaborator
    {
        return $this->findOneBy(['token' => $token]);
    }

    private function createEventQueryBuilder(Event $event): QueryBuilder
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
