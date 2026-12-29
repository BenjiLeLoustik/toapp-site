<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Category\CategoryManager;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\Category\CategoryCreateForm;
use App\Form\Admin\Category\CategoryEditForm;
use App\Icon\Enum\Icon;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/categories', name: 'category_')]
#[IsGranted(AdminPermission::Categories->value)]
class CategoryController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('category/index.html.twig', [
            'rows' => $this->get(CategoryRepository::class)->findAllForAdmin(),
            'eventCounts' => $this->get(EventRepository::class)->countBy('category'),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(CategoryCreateForm::class, ['icon' => Icon::Tag->value, 'enabled' => true]);
        $category = null;

        if ($this->submit($form, $request, function (array $data) use (&$category): void {
            $category = $this->categories()->create($data);
        })) {
            $this->addFlash('success', 'category.created');

            return $this->redirectToRoute('admin_category_edit', ['id' => $category->getId()]);
        }

        return $this->renderPage('category/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, CategoryRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $category = $this->categories()->find($id);
        $form = $this->createForm(CategoryEditForm::class, $this->categories()->settings($category));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->updateSettings($category, $data))) {
            $this->addFlash('success', 'category.saved');

            return $this->redirectToRoute('admin_category_edit', ['id' => $id]);
        }

        return $this->renderPage('category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'category.deleted',
            fn () => $this->categories()->delete($this->categories()->find($id)),
            'admin_category_index',
        );
    }

    private function categories(): CategoryManager
    {
        return $this->get(CategoryManager::class);
    }
}
