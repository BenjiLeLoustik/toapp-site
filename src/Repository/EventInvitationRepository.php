<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\EventInvitation;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventInvitationRepository extends AbstractRepository
{
    protected string $entityClass = EventInvitation::class;

    public function findByEvent(Event $event): array
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.user', 'u')
            ->addSelect('u')
            ->where('i.event = :event')
            ->setParameter('event', $event)
            ->orderBy('i.email')
            ->getResult();
    }

    public function findOneByToken(string $token): ?EventInvitation
    {
        return $this->findOneBy(['token' => $token]);
    }

    public function isInvited(Event $event, User $user): bool
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(i.id) AS total')
            ->where('i.event = :event')
            ->andWhere('(i.user = :user OR (i.user IS NULL AND i.email = :email))')
            ->setParameter('event', $event)
            ->setParameter('user', $user)
            ->setParameter('email', EventInvitation::normalize((string) $user->getEmail()))
            ->getSingleScalarResult() > 0;
    }
}
