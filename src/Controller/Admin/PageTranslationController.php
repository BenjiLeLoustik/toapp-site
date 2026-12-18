<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Page\PageTranslationForm;
use App\Page\PageContent;
use App\Page\PageManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/pages/{id}/translations', name: 'page_translation_')]
#[IsGranted(AdminPermission::Pages->value)]
class PageTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $page = $this->pages()->find($id);
        $form = $this->createForm(PageTranslationForm::class, $this->pages()->translation($page, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->pages()->saveTranslation($page, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_page_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('page/translation.html.twig', [
            'page' => $page,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'variables' => $this->get(PageContent::class)->variables(),
            'missing' => $this->get(PageContent::class)->missing((string) $page->getTranslation($locale)?->getContent()),
            'removable' => $locale !== $this->locales()->source() && $page->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->pages()->removeTranslation($this->pages()->find($id), $locale),
            'admin_page_edit',
            ['id' => $id],
        );
    }

    private function pages(): PageManager
    {
        return $this->get(PageManager::class);
    }
}
