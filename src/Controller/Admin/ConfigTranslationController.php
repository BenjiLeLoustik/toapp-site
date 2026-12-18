<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Website\ConfigTranslationForm;
use App\Website\ConfigManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/config/translations', name: 'config_translation_')]
#[IsGranted(AdminPermission::Config->value)]
class ConfigTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, string $locale, ConfigManager $configs): Response
    {
        $language = $this->locales()->get($locale);
        $config = $configs->get();
        $form = $this->createForm(ConfigTranslationForm::class, $configs->translation($config, $locale));

        if ($this->submit($form, $request, static fn (array $data) => $configs->saveTranslation($config, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_config_translation_edit', ['locale' => $locale]);
        }

        return $this->renderPage('config/translation.html.twig', [
            'config' => $config,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
        ]);
    }
}
