<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Article\ArticleCategoryManager;
use App\Controller\AdminBaseController;
use App\Form\Admin\ArticleCategory\ArticleCategoryTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/blog-categories/{id}/translations', name: 'blog_category_translation_')]
#[IsGranted(AdminPermission::BlogCategories->value)]
class ArticleCategoryTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $category = $this->categories()->find($id);
        $form = $this->createForm(ArticleCategoryTranslationForm::class, $this->categories()->translation($category, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->saveTranslation($category, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_blog_category_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('blog_category/translation.html.twig', [
            'category' => $category,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $category->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->categories()->removeTranslation($this->categories()->find($id), $locale),
            'admin_blog_category_edit',
            ['id' => $id],
        );
    }

    private function categories(): ArticleCategoryManager
    {
        return $this->get(ArticleCategoryManager::class);
    }
}
