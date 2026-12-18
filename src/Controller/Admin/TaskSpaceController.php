<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Dashboard\Task\TaskSpaceManager;
use App\Entity\AdminTaskSpace;
use App\Form\Admin\TaskSpace\TaskSpaceForm;
use App\Repository\AdminTaskRepository;
use App\Repository\AdminTaskSpaceRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/tasks/spaces', name: 'task_space_')]
class TaskSpaceController extends AdminBaseController
{
    private const INDEX_ROUTE = 'admin_task_space_index';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('task_space/index.html.twig', [
            'rows' => $this->spaces()->all(),
            'counts' => $this->get(AdminTaskRepository::class)->countBySpace(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(TaskSpaceForm::class, ['color' => AdminTaskSpace::DEFAULT_COLOR, 'icon' => AdminTaskSpace::DEFAULT_ICON]);

        if ($this->submit($form, $request, function (array $data): void {
            $this->spaces()->create($data);
        })) {
            $this->addFlash('success', 'task_space.created');

            return $this->redirectToRoute(self::INDEX_ROUTE);
        }

        return $this->renderPage('task_space/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, AdminTaskSpaceRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $space = $this->spaces()->find($id);
        $form = $this->createForm(TaskSpaceForm::class, $this->spaces()->data($space));

        if ($this->submit($form, $request, fn (array $data) => $this->spaces()->update($space, $data))) {
            $this->addFlash('success', 'task_space.saved');

            return $this->redirectToRoute(self::INDEX_ROUTE);
        }

        return $this->renderPage('task_space/edit.html.twig', [
            'space' => $space,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'task_space.deleted',
            fn () => $this->spaces()->delete($this->spaces()->find($id)),
            self::INDEX_ROUTE,
        );
    }

    private function spaces(): TaskSpaceManager
    {
        return $this->get(TaskSpaceManager::class);
    }
}
