<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Article\ArticleTranslationForm;
use App\Help\HelpArticleManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/help-articles/{id}/translations', name: 'help_article_translation_')]
#[IsGranted(AdminPermission::HelpArticles->value)]
class HelpArticleTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $article = $this->articles()->find($id);
        $form = $this->createForm(ArticleTranslationForm::class, $this->articles()->translation($article, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->articles()->saveTranslation($article, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_help_article_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('help_article/translation.html.twig', [
            'article' => $article,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $article->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->articles()->removeTranslation($this->articles()->find($id), $locale),
            'admin_help_article_edit',
            ['id' => $id],
        );
    }

    private function articles(): HelpArticleManager
    {
        return $this->get(HelpArticleManager::class);
    }
}
