<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Article\ArticleCategoryManager;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\ArticleCategory\ArticleCategoryCreateForm;
use App\Form\Admin\ArticleCategory\ArticleCategoryEditForm;
use App\Repository\ArticleCategoryRepository;
use App\Repository\ArticleRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/blog-categories', name: 'blog_category_')]
#[IsGranted(AdminPermission::BlogCategories->value)]
class ArticleCategoryController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('blog_category/index.html.twig', [
            'rows' => $this->get(ArticleCategoryRepository::class)->findAllForAdmin(),
            'articleCounts' => $this->get(ArticleRepository::class)->countByCategory(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ArticleCategoryCreateForm::class, ['enabled' => true]);
        $category = null;

        if ($this->submit($form, $request, function (array $data) use (&$category): void {
            $category = $this->categories()->create($data);
        })) {
            $this->addFlash('success', 'blog_category.created');

            return $this->redirectToRoute('admin_blog_category_edit', ['id' => $category->getId()]);
        }

        return $this->renderPage('blog_category/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, ArticleCategoryRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $category = $this->categories()->find($id);
        $form = $this->createForm(ArticleCategoryEditForm::class, $this->categories()->settings($category));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->updateSettings($category, $data))) {
            $this->addFlash('success', 'blog_category.saved');

            return $this->redirectToRoute('admin_blog_category_edit', ['id' => $id]);
        }

        return $this->renderPage('blog_category/edit.html.twig', [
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
            'blog_category.deleted',
            fn () => $this->categories()->delete($this->categories()->find($id)),
            'admin_blog_category_index',
        );
    }

    private function categories(): ArticleCategoryManager
    {
        return $this->get(ArticleCategoryManager::class);
    }
}
