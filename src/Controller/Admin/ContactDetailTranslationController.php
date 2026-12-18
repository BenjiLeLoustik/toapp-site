<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Contact\ContactDetailManager;
use App\Controller\AdminBaseController;
use App\Form\Admin\ContactDetail\ContactDetailTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/contact-details/{id}/translations', name: 'detail_translation_')]
#[IsGranted(AdminPermission::ContactDetails->value)]
class ContactDetailTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $detail = $this->details()->find($id);
        $form = $this->createForm(ContactDetailTranslationForm::class, $this->details()->translation($detail, $locale), ['type' => $locale === $source ? null : $detail->getType()]);

        if ($this->submit($form, $request, fn (array $data) => $this->details()->saveTranslation($detail, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_detail_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('detail/translation.html.twig', [
            'detail' => $detail,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $detail->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->details()->removeTranslation($this->details()->find($id), $locale),
            'admin_detail_edit',
            ['id' => $id],
        );
    }

    private function details(): ContactDetailManager
    {
        return $this->get(ContactDetailManager::class);
    }
}
