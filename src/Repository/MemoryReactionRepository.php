<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MemoryReaction;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class MemoryReactionRepository extends AbstractRepository
{
    protected string $entityClass = MemoryReaction::class;

    public function findOneFor(User $user, string $target): ?MemoryReaction
    {
        return $this->findOneBy(['user' => $user, 'target' => $target]);
    }

    public function summarize(array $targets): array
    {
        if ($targets === []) {
            return [];
        }

        $summary = [];

        foreach ($this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT target, type, COUNT(id) AS total FROM memory_reaction WHERE target IN (' . implode(',', array_fill(0, count($targets), '?')) . ') GROUP BY target, type ORDER BY total DESC',
            array_values($targets),
        ) as $row) {
            $summary[(string) $row['target']][(string) $row['type']] = (int) $row['total'];
        }

        return $summary;
    }

    public function findTypesFor(User $user, array $targets): array
    {
        if ($targets === []) {
            return [];
        }

        $types = [];

        foreach ($this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT target, type FROM memory_reaction WHERE user_id = ? AND target IN (' . implode(',', array_fill(0, count($targets), '?')) . ')',
            [$user->getId(), ...array_values($targets)],
        ) as $row) {
            $types[(string) $row['target']] = (string) $row['type'];
        }

        return $types;
    }
}
