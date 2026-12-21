<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Establishment\EstablishmentTypeManager;
use App\Form\Admin\EstablishmentType\EstablishmentTypeTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/establishment-types/{id}/translations', name: 'place_type_translation_')]
#[IsGranted(AdminPermission::EstablishmentTypes->value)]
class EstablishmentTypeTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $type = $this->types()->find($id);
        $form = $this->createForm(EstablishmentTypeTranslationForm::class, $this->types()->translation($type, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->types()->saveTranslation($type, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_place_type_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('establishment_type/translation.html.twig', [
            'type' => $type,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $type->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->types()->removeTranslation($this->types()->find($id), $locale),
            'admin_place_type_edit',
            ['id' => $id],
        );
    }

    private function types(): EstablishmentTypeManager
    {
        return $this->get(EstablishmentTypeManager::class);
    }
}
