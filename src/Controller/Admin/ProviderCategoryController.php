<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\ProviderCategory\ProviderCategoryCreateForm;
use App\Form\Admin\ProviderCategory\ProviderCategoryEditForm;
use App\Icon\Enum\Icon;
use App\Provider\ProviderCategoryManager;
use App\Repository\ProviderCategoryRepository;
use App\Repository\ProviderRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/provider-categories', name: 'service_category_')]
#[IsGranted(AdminPermission::ProviderCategories->value)]
class ProviderCategoryController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('provider_category/index.html.twig', [
            'rows' => $this->get(ProviderCategoryRepository::class)->findAllForAdmin(),
            'providerCounts' => $this->get(ProviderRepository::class)->countByCategory(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ProviderCategoryCreateForm::class, ['icon' => Icon::BriefcaseBusiness->value, 'enabled' => true]);
        $category = null;

        if ($this->submit($form, $request, function (array $data) use (&$category): void {
            $category = $this->categories()->create($data);
        })) {
            $this->addFlash('success', 'provider_category.created');

            return $this->redirectToRoute('admin_service_category_edit', ['id' => $category->getId()]);
        }

        return $this->renderPage('provider_category/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, ProviderCategoryRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $category = $this->categories()->find($id);
        $form = $this->createForm(ProviderCategoryEditForm::class, $this->categories()->settings($category));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->updateSettings($category, $data))) {
            $this->addFlash('success', 'provider_category.saved');

            return $this->redirectToRoute('admin_service_category_edit', ['id' => $id]);
        }

        return $this->renderPage('provider_category/edit.html.twig', [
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
            'provider_category.deleted',
            fn () => $this->categories()->delete($this->categories()->find($id)),
            'admin_service_category_index',
        );
    }

    private function categories(): ProviderCategoryManager
    {
        return $this->get(ProviderCategoryManager::class);
    }
}
