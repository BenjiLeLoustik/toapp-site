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
        $ranks = array_flip(array_values(array_unique(array_map('intval', array_filter($ids, 'is_scalar')))));
        $entities = $repository->findBy($criteria, self::ORDER);

        usort($entities, static fn (object $a, object $b): int => ($ranks[$a->getId()] ?? PHP_INT_MAX) <=> ($ranks[$b->getId()] ?? PHP_INT_MAX));

        foreach ($entities as $position => $entity) {
            $entity->setPosition($position);
        }

        $this->entityManager->flush();
    }
}
