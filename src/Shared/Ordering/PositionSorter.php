<?php

declare(strict_types=1);

namespace App\Shared\Ordering;

use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class PositionSorter
{
    private const ORDER = ['position' => 'ASC', 'id' => 'ASC'];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function next(AbstractRepository $repository, array $criteria = []): int
    {
        $last = $repository->findBy($criteria, ['position' => 'DESC'], 1)[0] ?? null;

        return $last === null ? 0 : $last->getPosition() + 1;
    }

    public function sort(AbstractRepository $repository, array $ids, array $criteria = []): void
    {
        $order = array_values(array_unique(array_map('intval', array_filter($ids, 'is_scalar'))));
        $entities = $repository->findBy($criteria, self::ORDER);
        $moved = [];
        $slots = [];

        foreach ($entities as $index => $entity) {
            if (in_array($entity->getId(), $order, true)) {
                $moved[$entity->getId()] = $entity;
                $slots[] = $index;
            }
        }

        foreach (array_values(array_filter(array_map(static fn (int $id): ?object => $moved[$id] ?? null, $order))) as $rank => $entity) {
            $entities[$slots[$rank]] = $entity;
        }

        foreach (array_values($entities) as $position => $entity) {
            $entity->setPosition($position);
        }

        $this->entityManager->flush();
    }
}
