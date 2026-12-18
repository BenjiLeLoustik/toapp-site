<?php

declare(strict_types=1);

namespace App\Dashboard\Task;

use App\Entity\AdminTaskStatus;
use App\Repository\AdminTaskRepository;
use App\Repository\AdminTaskStatusRepository;
use App\Shared\Exception\InvalidArgumentException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class TaskStatusManager
{
    public function __construct(
        private AdminTaskStatusRepository $statuses,
        private AdminTaskRepository $tasks,
        private PositionSorter $sorter,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function all(): array
    {
        return $this->statuses->findOrdered();
    }

    public function find(int $id): AdminTaskStatus
    {
        return $this->statuses->find($id) ?? throw new NotFoundException('task_status.not_found');
    }

    public function defaultOpen(): AdminTaskStatus
    {
        return $this->statuses->findFirst(false) ?? $this->create(['name' => 'À faire', 'color' => AdminTaskStatus::DEFAULT_COLOR, 'closed' => false]);
    }

    public function defaultClosed(): AdminTaskStatus
    {
        return $this->statuses->findFirst(true) ?? $this->create(['name' => 'Terminée', 'color' => '#16a34a', 'closed' => true]);
    }

    public function data(AdminTaskStatus $status): array
    {
        return [
            'name' => $status->getName(),
            'color' => $status->getColor(),
            'closed' => $status->isClosed(),
        ];
    }

    public function create(array $data): AdminTaskStatus
    {
        $status = $this->fill(new AdminTaskStatus(), $data)->setPosition($this->sorter->next($this->statuses));
        $this->statuses->save($status, true);

        return $status;
    }

    public function update(AdminTaskStatus $status, array $data): void
    {
        $closed = (bool) ($data['closed'] ?? false);

        if ($closed !== $status->isClosed()) {
            $this->assertNotLast($status);
        }

        $this->statuses->save($this->fill($status, $data));

        foreach ($this->tasks->findByStatus($status) as $task) {
            $task->setStatus($status);
        }

        $this->entityManager->flush();
    }

    public function delete(AdminTaskStatus $status): void
    {
        $this->assertNotLast($status);

        $replacement = $status->isClosed() ? $this->defaultClosed() : $this->defaultOpen();

        foreach ($this->statuses->findOrdered() as $candidate) {
            if ($candidate->getId() !== $status->getId() && $candidate->isClosed() === $status->isClosed()) {
                $replacement = $candidate;

                break;
            }
        }

        foreach ($this->tasks->findByStatus($status) as $task) {
            $task->setStatus($replacement);
        }

        $this->entityManager->flush();
        $this->statuses->delete($status, true);
    }

    private function assertNotLast(AdminTaskStatus $status): void
    {
        if ($this->statuses->countByType($status->isClosed()) <= 1) {
            throw new InvalidArgumentException($status->isClosed() ? 'task_status.last_closed' : 'task_status.last_open');
        }
    }

    private function fill(AdminTaskStatus $status, array $data): AdminTaskStatus
    {
        return $status
            ->setName((string) $data['name'])
            ->setColor((string) $data['color'])
            ->setClosed((bool) ($data['closed'] ?? false));
    }
}
