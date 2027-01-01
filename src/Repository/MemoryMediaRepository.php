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

    public function findRecent(Event $event, int $limit, int $offset = 0): array
    {
        return $this->createQueryBuilder('m')
            ->join('m.post', 'p')
            ->addSelect('p')
            ->join('p.author', 'a')
            ->addSelect('a')
            ->where('p.event = :event')
            ->setParameter('event', $event)
            ->orderBy('p.id', 'DESC')
            ->addOrderBy('m.position', 'ASC')
            ->addOrderBy('m.id', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getResult();
    }
}
