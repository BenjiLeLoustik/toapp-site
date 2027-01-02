<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Entity\HelpArticle;
use App\Form\Admin\HelpArticle\HelpArticleCreateForm;
use App\Form\Admin\HelpArticle\HelpArticleEditForm;
use App\Help\HelpArticleManager;
use App\Help\HelpStarter;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpCategoryRepository;
use App\Repository\HelpFeedbackRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/help-articles', name: 'help_article_')]
#[IsGranted(AdminPermission::HelpArticles->value)]
class HelpArticleController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('help_article/index.html.twig', [
            'rows' => $this->get(HelpArticleRepository::class)->findAllForAdmin(),
            'categories' => $this->categories(),
            'feedback' => $this->get(HelpFeedbackRepository::class)->countByArticle(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        if ($this->categories() === []) {
            $this->addFlash('success', 'help_article.category_first');

            return $this->redirectToRoute($this->isGranted(AdminPermission::HelpCategories->value) ? 'admin_help_category_create' : 'admin_help_article_index');
        }

        $form = $this->createForm(HelpArticleCreateForm::class, ['icon' => HelpArticle::DEFAULT_ICON, 'enabled' => true]);
        $article = null;

        if ($this->submit($form, $request, function (array $data) use (&$article): void {
            $article = $this->articles()->create($data);
        })) {
            $this->addFlash('success', 'help_article.created');

            return $this->redirectToRoute('admin_help_article_edit', ['id' => $article->getId()]);
        }

        return $this->renderPage('help_article/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, HelpArticleRepository::class);
    }

    #[Route('/starter', name: 'starter', methods: ['POST'])]
    public function starter(Request $request): Response
    {
        return $this->perform(
            $request,
            'help_article.starter_added',
            fn () => $this->get(HelpStarter::class)->create($this->locales()->source()),
            'admin_help_article_index',
        );
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $article = $this->articles()->find($id);
        $form = $this->createForm(HelpArticleEditForm::class, $this->articles()->settings($article));

        if ($this->submit($form, $request, fn (array $data) => $this->articles()->updateSettings($article, $data))) {
            $this->addFlash('success', 'help_article.saved');

            return $this->redirectToRoute('admin_help_article_edit', ['id' => $id]);
        }

        return $this->renderPage('help_article/edit.html.twig', [
            'article' => $article,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'help_article.deleted',
            fn () => $this->articles()->delete($this->articles()->find($id)),
            'admin_help_article_index',
        );
    }

    private function categories(): array
    {
        return $this->get(HelpCategoryRepository::class)->findAllForAdmin();
    }

    private function articles(): HelpArticleManager
    {
        return $this->get(HelpArticleManager::class);
    }
}
