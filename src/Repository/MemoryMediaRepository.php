<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\MemoryMedia;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class MemoryMediaRepository extends AbstractRepository
{
    protected string $entityClass = MemoryMedia::class;

    public function findOneForEvent(int $id, Event $event): ?MemoryMedia
    {
        return $this->createQueryBuilder('m')
            ->join('m.post', 'p')
            ->addSelect('p')
            ->where('m.id = :id')
            ->andWhere('p.event = :event')
            ->setParameter('id', $id)
            ->setParameter('event', $event)
            ->getOneOrNullResult();
    }
}
