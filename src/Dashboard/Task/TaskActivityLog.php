<?php

declare(strict_types=1);

namespace App\Dashboard\Task;

use App\Dashboard\Task\Enum\AdminTaskActivityType;
use App\Entity\AdminTask;
use App\Entity\AdminTaskActivity;
use App\Entity\User;
use App\Repository\AdminTaskActivityRepository;

class TaskActivityLog
{
    public function __construct(
        private AdminTaskActivityRepository $activities,
    ) {
    }

    public function record(
        AdminTask $task,
        AdminTaskActivityType $type,
        ?User $author,
        array $parameters = [],
        ?string $content = null,
        ?int $minutes = null,
    ): AdminTaskActivity {
        $activity = (new AdminTaskActivity($task, $type, $author))
            ->setParameters($parameters)
            ->setContent($content)
            ->setMinutes($minutes);

        $this->activities->save($activity);

        return $activity;
    }

    public function forTask(AdminTask $task): array
    {
        return $this->activities->findForTask($task);
    }

    public function find(AdminTask $task, int $id): ?AdminTaskActivity
    {
        $activity = $this->activities->find($id);

        return $activity?->getTask()?->getId() === $task->getId() ? $activity : null;
    }

    public function delete(AdminTaskActivity $activity): void
    {
        $this->activities->delete($activity);
    }
}
