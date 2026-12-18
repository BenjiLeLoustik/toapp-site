<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\User;
use App\Repository\AdminTaskRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class TaskViewHelper implements ViewFunctionInterface
{
    private ?int $count = null;

    public function __construct(
        private AdminTaskRepository $tasks,
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'admin_task_count';
    }

    public function __invoke(): int
    {
        $user = $this->security->getUser();

        return $this->count ??= $user instanceof User ? $this->tasks->countOpenAssignedTo($user) : 0;
    }
}
