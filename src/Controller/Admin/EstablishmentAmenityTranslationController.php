<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Establishment\EstablishmentAmenityManager;
use App\Form\Admin\EstablishmentAmenity\EstablishmentAmenityTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/establishment-amenities/{id}/translations', name: 'place_amenity_translation_')]
#[IsGranted(AdminPermission::EstablishmentAmenities->value)]
class EstablishmentAmenityTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $amenity = $this->amenities()->find($id);
        $form = $this->createForm(EstablishmentAmenityTranslationForm::class, $this->amenities()->translation($amenity, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->amenities()->saveTranslation($amenity, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_place_amenity_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('establishment_amenity/translation.html.twig', [
            'amenity' => $amenity,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $amenity->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->amenities()->removeTranslation($this->amenities()->find($id), $locale),
            'admin_place_amenity_edit',
            ['id' => $id],
        );
    }

    private function amenities(): EstablishmentAmenityManager
    {
        return $this->get(EstablishmentAmenityManager::class);
    }
}
