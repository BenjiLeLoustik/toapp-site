<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AdminBaseController;
use App\Dashboard\Task\AdminTaskManager;
use App\Dashboard\Task\TaskFilter;
use App\Dashboard\Task\TaskStatusManager;
use App\Entity\AdminTask;
use App\Shared\Exception\AppException;
use Closure;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\RedirectResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[Route('/tasks', name: 'task_')]
class TaskController extends AdminBaseController
{
    private const INDEX_ROUTE = 'admin_task_index';

    private const RETURN_PREFIX = '/admin';

    private const INDEX_PATTERN = '\d{1,3}';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $filter = TaskFilter::fromRequest($request);
        $open = $request->query->getString('task');
        $task = null;

        if (ctype_digit($open)) {
            try {
                $task = $this->tasks()->find((int) $open);
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }
        }

        return $this->renderPage('task/index.html.twig', [
            ...$this->tasks()->board($filter, $this->pageNumber($request), $this->getUser(), $this->pageSize($request)),
            'query' => $filter->toQuery(),
            'back' => $this->generateUrl(self::INDEX_ROUTE, [...$filter->toQuery(), ...($this->pageNumber($request) > 1 ? ['page' => $this->pageNumber($request)] : [])]),
            'detail' => $task === null ? null : $this->tasks()->detail($task),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        if (!$request->isXmlHttpRequest()) {
            return $this->redirectToRoute(self::INDEX_ROUTE, ['task' => $task->getId()]);
        }

        return $this->renderPage('task/_detail.html.twig', [
            ...$this->tasks()->detail($task),
            'statuses' => $this->get(TaskStatusManager::class)->all(),
            'back' => $this->back($request, null),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        $form = $this->tasks()->form();
        $task = null;

        $this->handle($request, $form, 'task.created', 'task.invalid', function (array $data) use (&$task): void {
            $task = $this->tasks()->create($data, $this->getUser());
        });

        return $this->redirectBack($request, $task);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        $this->handle($request, $this->tasks()->form($task), 'task.saved', 'task.invalid', fn (array $data) => $this->tasks()->update($task, $data, $this->getUser()));

        return $this->redirectBack($request, $task);
    }

    #[Route('/{id}/status/{status}', name: 'status', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'status' => self::ID_PATTERN])]
    public function status(Request $request, int $id, int $status): Response
    {
        $task = $this->tasks()->find($id);

        return $this->act($request, $task, 'task.status_changed', fn () => $this->tasks()->changeStatus(
            $task,
            $this->get(TaskStatusManager::class)->find($status),
            $this->getUser(),
        ));
    }

    #[Route('/{id}/complete', name: 'complete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function complete(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        return $this->act($request, $task, 'task.status_changed', fn () => $this->tasks()->complete($task, $this->getUser()));
    }

    #[Route('/{id}/reopen', name: 'reopen', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reopen(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        return $this->act($request, $task, 'task.status_changed', fn () => $this->tasks()->reopen($task, $this->getUser()));
    }

    #[Route('/{id}/comment', name: 'comment', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function comment(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        $this->handle($request, $this->tasks()->commentForm(), 'task.commented', 'task.comment_invalid', fn (array $data) => $this->tasks()->comment($task, $this->getUser(), (string) $data['content']));

        return $this->redirectBack($request, $task);
    }

    #[Route('/{id}/time', name: 'time', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function time(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        $this->handle($request, $this->tasks()->timeForm(), 'task.time_added', 'task.time_invalid', fn (array $data) => $this->tasks()->addTime($task, $this->getUser(), $data));

        return $this->redirectBack($request, $task);
    }

    #[Route('/{id}/activity/{activity}/delete', name: 'activity_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'activity' => self::ID_PATTERN])]
    public function deleteActivity(Request $request, int $id, int $activity): Response
    {
        $task = $this->tasks()->find($id);

        return $this->act($request, $task, 'task.activity_deleted', fn () => $this->tasks()->removeActivity($task, $activity, $this->getUser()));
    }

    #[Route('/{id}/links', name: 'link', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function link(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        $this->handle($request, $this->tasks()->linkForm(), 'task.link_added', 'task.link_invalid', fn (array $data) => $this->tasks()->addLink($task, $this->getUser(), $data));

        return $this->redirectBack($request, $task);
    }

    #[Route('/{id}/links/{index}/delete', name: 'link_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'index' => self::INDEX_PATTERN])]
    public function deleteLink(Request $request, int $id, int $index): Response
    {
        $task = $this->tasks()->find($id);

        return $this->act($request, $task, 'task.link_deleted', fn () => $this->tasks()->removeLink($task, $index, $this->getUser()));
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        $task = $this->tasks()->find($id);

        return $this->act($request, null, 'task.deleted', fn () => $this->tasks()->delete($task));
    }

    private function handle(Request $request, FormInterface $form, string $success, string $invalid, Closure $save): void
    {
        if ($this->submit($form, $request, $save)) {
            $this->addFlash('success', $success);

            return;
        }

        $errors = array_map(static fn (object $error): string => $error->getMessage(), $form->getErrors());

        $this->addFlash('danger', $errors === []
            ? $this->get(TranslationManagerInterface::class)->translate($invalid, [], 'admin_messages')
            : implode(' ', array_unique($errors)));
    }

    private function act(Request $request, ?AdminTask $task, string $success, Closure $action): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectBack($request, $task);
        }

        try {
            $action();
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectBack($request, $task);
    }

    private function redirectBack(Request $request, ?AdminTask $task): RedirectResponse
    {
        $back = $this->back($request, $task);

        return new RedirectResponse($back ?? $this->generateUrl(self::INDEX_ROUTE, $task?->getId() === null ? [] : ['task' => $task->getId()]));
    }

    private function back(Request $request, ?AdminTask $task): ?string
    {
        $back = $request->request->getString('_back', $request->query->getString('_back'));

        if (!str_starts_with($back, self::RETURN_PREFIX) || str_starts_with($back, '//') || str_contains($back, '\\')) {
            return null;
        }

        $parts = parse_url($back);

        if ($parts === false || ($parts['path'] ?? '') !== $this->generateUrl(self::INDEX_ROUTE)) {
            return $back;
        }

        parse_str($parts['query'] ?? '', $query);
        unset($query['task']);

        if ($task?->getId() !== null) {
            $query['task'] = $task->getId();
        }

        return $parts['path'] . ($query === [] ? '' : '?' . http_build_query($query));
    }

    private function tasks(): AdminTaskManager
    {
        return $this->get(AdminTaskManager::class);
    }
}
