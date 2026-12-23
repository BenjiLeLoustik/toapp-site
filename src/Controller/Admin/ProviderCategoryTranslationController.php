<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\ProviderCategory\ProviderCategoryTranslationForm;
use App\Provider\ProviderCategoryManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/provider-categories/{id}/translations', name: 'service_category_translation_')]
#[IsGranted(AdminPermission::ProviderCategories->value)]
class ProviderCategoryTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $category = $this->categories()->find($id);
        $form = $this->createForm(ProviderCategoryTranslationForm::class, $this->categories()->translation($category, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->categories()->saveTranslation($category, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_service_category_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('provider_category/translation.html.twig', [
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
            'admin_service_category_edit',
            ['id' => $id],
        );
    }

    private function categories(): ProviderCategoryManager
    {
        return $this->get(ProviderCategoryManager::class);
    }
}
