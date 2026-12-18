<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Contact\ContactSubjectManager;
use App\Controller\AdminBaseController;
use App\Form\Admin\ContactSubject\ContactSubjectTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/contact-subjects/{id}/translations', name: 'subject_translation_')]
#[IsGranted(AdminPermission::ContactSubjects->value)]
class ContactSubjectTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $subject = $this->subjects()->find($id);
        $form = $this->createForm(ContactSubjectTranslationForm::class, $this->subjects()->translation($subject, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->subjects()->saveTranslation($subject, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_subject_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('subject/translation.html.twig', [
            'subject' => $subject,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $subject->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->subjects()->removeTranslation($this->subjects()->find($id), $locale),
            'admin_subject_edit',
            ['id' => $id],
        );
    }

    private function subjects(): ContactSubjectManager
    {
        return $this->get(ContactSubjectManager::class);
    }
}
