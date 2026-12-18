<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Dashboard\Task\TaskStatusManager;
use App\Entity\AdminTaskStatus;
use App\Form\Admin\TaskStatus\TaskStatusForm;
use App\Repository\AdminTaskRepository;
use App\Repository\AdminTaskStatusRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/tasks/statuses', name: 'task_status_')]
class TaskStatusController extends AdminBaseController
{
    private const INDEX_ROUTE = 'admin_task_status_index';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('task_status/index.html.twig', [
            'rows' => $this->statuses()->all(),
            'counts' => $this->get(AdminTaskRepository::class)->countByStatus(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(TaskStatusForm::class, ['color' => AdminTaskStatus::DEFAULT_COLOR, 'closed' => false]);

        if ($this->submit($form, $request, function (array $data): void {
            $this->statuses()->create($data);
        })) {
            $this->addFlash('success', 'task_status.created');

            return $this->redirectToRoute(self::INDEX_ROUTE);
        }

        return $this->renderPage('task_status/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, AdminTaskStatusRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $status = $this->statuses()->find($id);
        $form = $this->createForm(TaskStatusForm::class, $this->statuses()->data($status));

        if ($this->submit($form, $request, fn (array $data) => $this->statuses()->update($status, $data))) {
            $this->addFlash('success', 'task_status.saved');

            return $this->redirectToRoute(self::INDEX_ROUTE);
        }

        return $this->renderPage('task_status/edit.html.twig', [
            'status' => $status,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'task_status.deleted',
            fn () => $this->statuses()->delete($this->statuses()->find($id)),
            self::INDEX_ROUTE,
        );
    }

    private function statuses(): TaskStatusManager
    {
        return $this->get(TaskStatusManager::class);
    }
}
