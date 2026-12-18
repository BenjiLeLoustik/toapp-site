<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Article\ArticleManager;
use App\Controller\AdminBaseController;
use App\Form\Admin\Article\ArticleCreateForm;
use App\Form\Admin\Article\ArticleEditForm;
use App\Repository\ArticleRepository;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/articles', name: 'article_')]
#[IsGranted(AdminPermission::Articles->value)]
class ArticleController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('article/index.html.twig', [
            'rows' => $this->get(ArticleRepository::class)->findAllForAdmin(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ArticleCreateForm::class);
        $article = null;

        if ($this->submit($form, $request, function (array $data, FormInterface $form) use (&$article): void {
            $article = $this->articles()->create($data, $form->get('cover')->getData(), $this->getUser());
        })) {
            $this->addFlash('success', 'article.created');

            return $this->redirectToRoute('admin_article_edit', ['id' => $article->getId()]);
        }

        return $this->renderPage('article/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $article = $this->articles()->find($id);
        $form = $this->createForm(ArticleEditForm::class, $this->articles()->settings($article));

        if ($this->submit($form, $request, fn (array $data, FormInterface $form) => $this->articles()->updateSettings(
            $article,
            $data,
            $form->get('cover')->getData(),
        ))) {
            $this->addFlash('success', $article->isPublished() ? 'article.saved_published' : 'article.saved_draft');

            return $this->redirectToRoute('admin_article_edit', ['id' => $id]);
        }

        return $this->renderPage('article/edit.html.twig', [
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
            'article.deleted',
            fn () => $this->articles()->delete($this->articles()->find($id)),
            'admin_article_index',
        );
    }

    private function articles(): ArticleManager
    {
        return $this->get(ArticleManager::class);
    }
}
