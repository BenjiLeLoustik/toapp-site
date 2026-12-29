<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Entity\ProductCategory;
use App\Form\Admin\ProviderCategory\ProviderCategoryCreateForm;
use App\Form\Admin\ProviderCategory\ProviderCategoryEditForm;
use App\Form\Admin\ProviderCategory\ProviderCategoryTranslationForm;
use App\Repository\ProductCategoryRepository;
use App\Store\ProductCategoryManager;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/store-categories', name: 'store_category_')]
#[IsGranted(AdminPermission::StoreCategories->value)]
class StoreCategoryController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(ProductCategoryRepository $categories): Response
    {
        return $this->renderPage('store_category/index.html.twig', [
            'rows' => $categories->findAllForAdmin(),
            'productCounts' => $categories->countProducts(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ProviderCategoryCreateForm::class, ['icon' => ProductCategory::DEFAULT_ICON, 'enabled' => true]);
        $category = null;

        if ($this->submit($form, $request, function (array $data) use (&$category): void {
            $category = $this->categories()->create($data);
        })) {
            $this->addFlash('success', 'store_category.created');

            return $this->redirectToRoute('admin_store_category_edit', ['id' => $category->getId()]);
        }

        return $this->renderPage('store_category/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, ProductCategoryRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $category = $this->categories()->find($id);
        $form = $this->createForm(ProviderCategoryEditForm::class, $this->categories()->settings($category));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->updateSettings($category, $data))) {
            $this->addFlash('success', 'store_category.saved');

            return $this->redirectToRoute('admin_store_category_edit', ['id' => $id]);
        }

        return $this->renderPage('store_category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/translations/{locale}', name: 'translation_edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function editTranslation(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $category = $this->categories()->find($id);
        $form = $this->createForm(ProviderCategoryTranslationForm::class, $this->categories()->translation($category, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->saveTranslation($category, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_store_category_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('store_category/translation.html.twig', [
            'category' => $category,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $this->locales()->source() && $category->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{id}/translations/{locale}/delete', name: 'translation_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function deleteTranslation(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->categories()->removeTranslation($this->categories()->find($id), $locale),
            'admin_store_category_edit',
            ['id' => $id],
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'store_category.deleted',
            fn () => $this->categories()->delete($this->categories()->find($id)),
            'admin_store_category_index',
        );
    }

    private function categories(): ProductCategoryManager
    {
        return $this->get(ProductCategoryManager::class);
    }
}
