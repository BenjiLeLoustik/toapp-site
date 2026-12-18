<?php

declare(strict_types=1);

namespace App\Dashboard\Task;

use App\Entity\AdminTaskSpace;
use App\Repository\AdminTaskSpaceRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;

class TaskSpaceManager
{
    public function __construct(
        private AdminTaskSpaceRepository $spaces,
        private PositionSorter $sorter,
    ) {
    }

    public function all(): array
    {
        return $this->spaces->findOrdered();
    }

    public function find(int $id): AdminTaskSpace
    {
        return $this->spaces->find($id) ?? throw new NotFoundException('task_space.not_found');
    }

    public function data(AdminTaskSpace $space): array
    {
        return [
            'name' => $space->getName(),
            'icon' => $space->getIcon(),
            'color' => $space->getColor(),
            'description' => $space->getDescription(),
        ];
    }

    public function create(array $data): AdminTaskSpace
    {
        $space = $this->fill(new AdminTaskSpace(), $data)->setPosition($this->sorter->next($this->spaces));
        $this->spaces->save($space, true);

        return $space;
    }

    public function update(AdminTaskSpace $space, array $data): void
    {
        $this->spaces->save($this->fill($space, $data), true);
    }

    public function delete(AdminTaskSpace $space): void
    {
        $this->spaces->delete($space, true);
    }

    private function fill(AdminTaskSpace $space, array $data): AdminTaskSpace
    {
        return $space
            ->setName((string) $data['name'])
            ->setIcon((string) ($data['icon'] ?: AdminTaskSpace::DEFAULT_ICON))
            ->setColor((string) $data['color'])
            ->setDescription($data['description'] ?? null);
    }
}
