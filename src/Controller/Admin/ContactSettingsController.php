<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Contact\ContactSettingsManager;
use App\Contact\OpeningHours;
use App\Controller\AdminBaseController;
use App\Form\Admin\Contact\ContactSettingsForm;
use App\Form\Admin\Contact\ContactSettingsTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/contact-settings', name: 'inbox_')]
#[IsGranted(AdminPermission::ContactSettings->value)]
class ContactSettingsController extends AdminBaseController
{
    #[Route('', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ContactSettingsManager $manager): Response
    {
        $settings = $manager->get();
        $form = $this->createForm(ContactSettingsForm::class, $manager->data($settings));

        if ($this->submit($form, $request, static fn (array $data) => $manager->update($settings, $data))) {
            $this->addFlash('success', 'inbox.saved');

            return $this->redirectToRoute('admin_inbox_edit');
        }

        $days = [];

        foreach (OpeningHours::DAYS as $day) {
            $days[$day] = $manager->dayName($day);
        }

        return $this->renderPage('contact/settings.html.twig', [
            'settings' => $settings,
            'form' => $form,
            'days' => $days,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/translations/{locale}', name: 'translation_edit', methods: ['GET', 'POST'], requirements: ['locale' => self::LOCALE_PATTERN])]
    public function editTranslation(Request $request, string $locale, ContactSettingsManager $manager): Response
    {
        $language = $this->locales()->get($locale);
        $settings = $manager->get();
        $form = $this->createForm(ContactSettingsTranslationForm::class, $manager->translation($settings, $locale));

        if ($this->submit($form, $request, static fn (array $data) => $manager->saveTranslation($settings, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_inbox_translation_edit', ['locale' => $locale]);
        }

        return $this->renderPage('contact/settings_translation.html.twig', [
            'settings' => $settings,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
        ]);
    }
}
