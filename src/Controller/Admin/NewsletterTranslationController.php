<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Newsletter\NewsletterContentForm;
use App\Newsletter\NewsletterManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/newsletters/{id}/translations', name: 'newsletter_translation_')]
#[IsGranted(AdminPermission::Newsletters->value)]
class NewsletterTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $newsletter = $this->newsletters()->find($id);

        if (!$newsletter->isDraft()) {
            return $this->redirectToRoute('admin_newsletter_show', ['id' => $id, 'locale' => $locale]);
        }

        $form = $this->createForm(NewsletterContentForm::class, $this->newsletters()->translation($newsletter, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->newsletters()->saveTranslation($newsletter, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_newsletter_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('newsletter/translation.html.twig', [
            'newsletter' => $newsletter,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $newsletter->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->newsletters()->removeTranslation($this->newsletters()->find($id), $locale),
            'admin_newsletter_show',
            ['id' => $id],
        );
    }

    private function newsletters(): NewsletterManager
    {
        return $this->get(NewsletterManager::class);
    }
}
