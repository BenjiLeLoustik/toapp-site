<?php

declare(strict_types=1);

namespace App\Dashboard\Task;

use App\Dashboard\Task\Enum\AdminTaskActivityType;
use App\Dashboard\Task\Enum\AdminTaskPriority;
use App\Entity\AdminTask;
use App\Entity\AdminTaskSpace;
use App\Entity\AdminTaskStatus;
use App\Entity\User;
use App\Form\Admin\Task\AdminTaskForm;
use App\Form\Admin\Task\TaskCommentForm;
use App\Form\Admin\Task\TaskLinkForm;
use App\Form\Admin\Task\TaskTimeForm;
use App\Notification\NotificationManager;
use App\Repository\AdminTaskRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\AccessDeniedException;
use App\Shared\Exception\InvalidArgumentException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Page;
use App\Shared\Pagination\Paginator;
use DateTimeImmutable;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Form\FormManagerInterface;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class AdminTaskManager
{
    public const PER_PAGE = 25;

    private const DONE_LIMIT = 5;

    private const FORM_PREFIX = 'task_';

    private const DATE_FORMAT = 'Y-m-d';

    private const MINUTES_PER_HOUR = 60;

    private const EXCERPT_LENGTH = 160;

    private ?array $admins = null;

    public function __construct(
        private AdminTaskRepository $tasks,
        private UserRepository $users,
        private FormManagerInterface $forms,
        private NotificationManager $notifications,
        private AutomaticTasks $automaticTasks,
        private TaskStatusManager $statuses,
        private TaskSpaceManager $spaces,
        private TaskActivityLog $activities,
        private Paginator $paginator,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function overview(?User $viewer): array
    {
        $this->automaticTasks->sync();

        $open = $this->sortOpen($this->tasks->findOpen());

        return [
            'open' => $open,
            'mine' => count(array_filter($open, static fn (AdminTask $task): bool => $task->isAssignedTo($viewer))),
            'done' => $this->tasks->findDone(self::DONE_LIMIT),
            'form' => $this->form(),
        ];
    }

    public function board(TaskFilter $filter, int $number, ?User $viewer, int $perPage = self::PER_PAGE): array
    {
        $this->automaticTasks->sync();

        return [
            'page' => $this->paginate($filter, $number, $viewer, $perPage),
            'filter' => $filter,
            'spaces' => $this->spaces->all(),
            'statuses' => $this->statuses->all(),
            'counts' => $this->tasks->countOpenBySpace(),
            'admins' => $this->adminList(),
            'priorities' => AdminTaskPriority::cases(),
            'form' => $this->form(null, ctype_digit((string) $filter->space) ? (int) $filter->space : null),
        ];
    }

    public function detail(AdminTask $task): array
    {
        return [
            'task' => $task,
            'activities' => $this->activities->forTask($task),
            'form' => $this->form($task),
            'commentForm' => $this->commentForm(),
            'timeForm' => $this->timeForm(),
            'linkForm' => $this->linkForm(),
        ];
    }

    public function form(?AdminTask $task = null, ?int $space = null): FormInterface
    {
        return $this->forms->createNamed(
            self::FORM_PREFIX . ($task?->getId() ?? 'new'),
            AdminTaskForm::class,
            $task === null ? [
                'priority' => AdminTaskPriority::Normal->value,
                'status' => (string) $this->statuses->defaultOpen()->getId(),
                'space' => $space === null ? null : (string) $space,
            ] : [
                'title' => $task->getTitle(),
                'description' => $task->getDescription(),
                'priority' => $task->getPriority()->value,
                'status' => (string) ($task->getStatus() ?? $this->statuses->defaultOpen())->getId(),
                'space' => $task->getSpace()?->getId() === null ? null : (string) $task->getSpace()->getId(),
                'dueAt' => $task->getDueAt(),
                'assignees' => array_map(static fn (User $user): string => (string) $user->getId(), iterator_to_array($task->getAssignees(), false)),
            ],
            [
                'admins' => $this->choices(),
                'statuses' => $this->statusChoices(),
                'spaces' => $this->spaceChoices(),
            ],
        );
    }

    public function commentForm(): FormInterface
    {
        return $this->forms->createNamed(self::FORM_PREFIX . 'comment', TaskCommentForm::class);
    }

    public function timeForm(): FormInterface
    {
        return $this->forms->createNamed(self::FORM_PREFIX . 'time', TaskTimeForm::class);
    }

    public function linkForm(): FormInterface
    {
        return $this->forms->createNamed(self::FORM_PREFIX . 'link', TaskLinkForm::class);
    }

    public function find(int $id): AdminTask
    {
        return $this->tasks->find($id) ?? throw new NotFoundException('task.not_found');
    }

    public function countMine(User $user): int
    {
        return $this->tasks->countOpenAssignedTo($user);
    }

    public function create(array $data, User $author): AdminTask
    {
        $task = (new AdminTask())->setAuthor($author);
        $assignees = $this->admins($data['assignees'] ?? []);

        $this->fill($task, $data, $assignees);
        $this->tasks->save($task);
        $this->activities->record($task, AdminTaskActivityType::Created, $author);
        $this->entityManager->flush();

        $this->notifyAssigned($task, $assignees, $author);

        return $task;
    }

    public function update(AdminTask $task, array $data, User $author): void
    {
        $before = $this->snapshot($task);
        $previous = iterator_to_array($task->getAssignees(), false);
        $assignees = $this->admins($data['assignees'] ?? []);

        $this->fill($task, $data, $assignees);
        $this->tasks->save($task);
        $this->recordChanges($task, $before, $this->snapshot($task), $previous, $assignees, $author);
        $this->entityManager->flush();

        $this->notifyAssigned($task, array_filter($assignees, static fn (User $user): bool => !in_array($user, $previous, true)), $author);
    }

    public function complete(AdminTask $task, User $author): void
    {
        $this->changeStatus($task, $this->statuses->defaultClosed(), $author);
    }

    public function reopen(AdminTask $task, User $author): void
    {
        $this->changeStatus($task, $this->statuses->defaultOpen(), $author);
    }

    public function changeStatus(AdminTask $task, AdminTaskStatus $status, User $author): void
    {
        $previous = $task->getStatus();

        if ($previous?->getId() === $status->getId()) {
            return;
        }

        $this->tasks->save($task->setStatus($status));
        $this->activities->record($task, AdminTaskActivityType::Status, $author, $this->statusChange($previous, $status));
        $this->entityManager->flush();
    }

    public function comment(AdminTask $task, User $author, string $content): void
    {
        $this->activities->record($task, AdminTaskActivityType::Comment, $author, [], $content);
        $this->entityManager->flush();

        $excerpt = mb_strimwidth(preg_replace('/\s+/', ' ', trim($content)) ?? '', 0, self::EXCERPT_LENGTH, '…');

        foreach ($this->participants($task, $author) as $recipient) {
            $this->notifications->taskComment($task, $recipient, $author, $excerpt);
        }
    }

    public function addTime(AdminTask $task, User $author, array $data): void
    {
        $minutes = (int) ($data['hours'] ?? 0) * self::MINUTES_PER_HOUR + (int) ($data['minutes'] ?? 0);

        if ($minutes <= 0) {
            throw new InvalidArgumentException('task.time_empty');
        }

        $task->addMinutesSpent($minutes);
        $this->tasks->save($task);
        $this->activities->record($task, AdminTaskActivityType::Time, $author, [], $data['note'] ?? null, $minutes);
        $this->entityManager->flush();
    }

    public function removeActivity(AdminTask $task, int $id, User $user): void
    {
        $activity = $this->activities->find($task, $id) ?? throw new NotFoundException('task.activity_not_found');

        if (!$activity->getType()->isMessage() || !$activity->isWrittenBy($user)) {
            throw new AccessDeniedException('task.activity_forbidden');
        }

        if ($activity->getType() === AdminTaskActivityType::Time) {
            $this->tasks->save($task->addMinutesSpent(-(int) $activity->getMinutes()));
        }

        $this->activities->delete($activity);
        $this->entityManager->flush();
    }

    public function addLink(AdminTask $task, User $author, array $data): void
    {
        $url = trim((string) $data['url']);
        $label = $data['label'] ?? null;

        $this->tasks->save($task->addLink($url, $label));
        $this->activities->record($task, AdminTaskActivityType::Link, $author, ['url' => $url, 'label' => $label, 'removed' => false]);
        $this->entityManager->flush();
    }

    public function removeLink(AdminTask $task, int $index, User $author): void
    {
        $link = $task->removeLink($index) ?? throw new NotFoundException('task.link_not_found');

        $this->tasks->save($task);
        $this->activities->record($task, AdminTaskActivityType::Link, $author, [...$link, 'removed' => true]);
        $this->entityManager->flush();
    }

    public function delete(AdminTask $task): void
    {
        $this->tasks->delete($task, true);
    }

    private function paginate(TaskFilter $filter, int $number, ?User $viewer, int $perPage): Page
    {
        return $this->paginator->paginate($this->tasks->createFilterQuery($filter, $viewer), $number, $perPage);
    }

    private function fill(AdminTask $task, array $data, array $assignees): void
    {
        $task
            ->setTitle((string) $data['title'])
            ->setDescription($data['description'] ?? null)
            ->setPriority(AdminTaskPriority::from((string) $data['priority']))
            ->setStatus($this->status($data['status'] ?? null))
            ->setSpace($this->space($data['space'] ?? null))
            ->setDueAt($data['dueAt'] ?? null)
            ->setAssignees($assignees);
    }

    private function snapshot(AdminTask $task): array
    {
        return [
            'title' => $task->getTitle(),
            'status' => $task->getStatus(),
            'priority' => $task->getPriority(),
            'space' => $task->getSpace(),
            'dueAt' => $task->getDueAt()?->format(self::DATE_FORMAT),
        ];
    }

    private function recordChanges(AdminTask $task, array $before, array $after, array $previous, array $assignees, User $author): void
    {
        if ($before['title'] !== $after['title']) {
            $this->activities->record($task, AdminTaskActivityType::Title, $author, ['from' => $before['title'], 'to' => $after['title']]);
        }

        if ($before['status']?->getId() !== $after['status']?->getId()) {
            $this->activities->record($task, AdminTaskActivityType::Status, $author, $this->statusChange($before['status'], $after['status']));
        }

        if ($before['priority'] !== $after['priority']) {
            $this->activities->record($task, AdminTaskActivityType::Priority, $author, ['from' => $before['priority']->value, 'to' => $after['priority']->value]);
        }

        if ($before['space']?->getId() !== $after['space']?->getId()) {
            $this->activities->record($task, AdminTaskActivityType::Space, $author, [
                'from' => $before['space']?->getName(),
                'to' => $after['space']?->getName(),
                'color' => $after['space']?->getColor(),
            ]);
        }

        if ($before['dueAt'] !== $after['dueAt']) {
            $this->activities->record($task, AdminTaskActivityType::DueAt, $author, ['from' => $before['dueAt'], 'to' => $after['dueAt']]);
        }

        $added = array_values(array_filter($assignees, static fn (User $user): bool => !in_array($user, $previous, true)));
        $removed = array_values(array_filter($previous, static fn (User $user): bool => !in_array($user, $assignees, true)));

        if ($added !== [] || $removed !== []) {
            $this->activities->record($task, AdminTaskActivityType::Assignees, $author, [
                'added' => array_map($this->name(...), $added),
                'removed' => array_map($this->name(...), $removed),
            ]);
        }
    }

    private function statusChange(?AdminTaskStatus $from, ?AdminTaskStatus $to): array
    {
        return [
            'from' => $from?->getName(),
            'to' => $to?->getName(),
            'color' => $to?->getColor(),
        ];
    }

    private function participants(AdminTask $task, User $author): array
    {
        $people = iterator_to_array($task->getAssignees(), false);

        if ($task->getAuthor() !== null) {
            $people[] = $task->getAuthor();
        }

        $recipients = [];

        foreach ($people as $person) {
            if ($person->getId() !== $author->getId() && !$person->isBlocked() && !$person->isDeleted()) {
                $recipients[$person->getId()] = $person;
            }
        }

        return array_values($recipients);
    }

    private function notifyAssigned(AdminTask $task, array $assignees, User $author): void
    {
        foreach ($assignees as $assignee) {
            if ($assignee->getId() !== $author->getId()) {
                $this->notifications->taskAssigned($task, $assignee, $author);
            }
        }
    }

    private function sortOpen(array $open): array
    {
        $never = new DateTimeImmutable('9999-12-31');

        usort($open, static fn (AdminTask $a, AdminTask $b): int => [
            $a->getPriority()->rank(),
            $a->getDueAt() ?? $never,
            -$a->getId(),
        ] <=> [
            $b->getPriority()->rank(),
            $b->getDueAt() ?? $never,
            -$b->getId(),
        ]);

        return $open;
    }

    private function status(mixed $id): AdminTaskStatus
    {
        foreach ($this->statuses->all() as $status) {
            if ((string) $status->getId() === (string) $id) {
                return $status;
            }
        }

        return $this->statuses->defaultOpen();
    }

    private function space(mixed $id): ?AdminTaskSpace
    {
        foreach ($this->spaces->all() as $space) {
            if ((string) $space->getId() === (string) $id) {
                return $space;
            }
        }

        return null;
    }

    private function name(User $user): string
    {
        return $user->getFullName() ?: (string) $user->getEmail();
    }

    private function admins(array $ids): array
    {
        $ids = array_map('intval', $ids);

        return array_values(array_filter($this->adminList(), static fn (User $user): bool => in_array($user->getId(), $ids, true)));
    }

    private function choices(): array
    {
        $choices = [];

        foreach ($this->adminList() as $user) {
            $choices[$this->name($user)] = (string) $user->getId();
        }

        return $choices;
    }

    private function statusChoices(): array
    {
        $choices = [];

        foreach ($this->statuses->all() as $status) {
            $choices[$status->getName()] = (string) $status->getId();
        }

        return $choices;
    }

    private function spaceChoices(): array
    {
        $choices = [];

        foreach ($this->spaces->all() as $space) {
            $choices[$space->getName()] = (string) $space->getId();
        }

        return $choices;
    }

    private function adminList(): array
    {
        return $this->admins ??= array_values(array_filter(
            $this->users->findAdmins(),
            static fn (User $user): bool => !$user->isBlocked() && !$user->isDeleted(),
        ));
    }
}
