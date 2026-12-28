<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Shop\ShopSettingsForm;
use App\Form\Admin\Shop\ShopSettingsTranslationForm;
use App\Wallet\Purchase\PurchaseReversals;
use App\Wallet\Purchase\TikoPurchaseManager;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\Shop\ShopSettingsManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/shop-settings', name: 'shop_')]
#[IsGranted(AdminPermission::ShopSettings->value)]
class ShopSettingsController extends AdminBaseController
{
    #[Route('', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ShopSettingsManager $manager): Response
    {
        $settings = $manager->get();
        $form = $this->createForm(ShopSettingsForm::class, $manager->data($settings));

        if ($this->submit($form, $request, static fn (array $data) => $manager->update($settings, $data))) {
            $this->addFlash('success', 'shop.saved');

            return $this->redirectToRoute('admin_shop_edit');
        }

        return $this->renderPage('shop/settings.html.twig', [
            'settings' => $settings,
            'form' => $form,
            'statuses' => $this->get(ShopPayment::class)->statuses(),
            'events' => [...TikoPurchaseManager::COMPLETED_EVENTS, ...PurchaseReversals::EVENTS],
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/translations/{locale}', name: 'translation_edit', methods: ['GET', 'POST'], requirements: ['locale' => self::LOCALE_PATTERN])]
    public function editTranslation(Request $request, string $locale, ShopSettingsManager $manager): Response
    {
        $language = $this->locales()->get($locale);
        $settings = $manager->get();
        $form = $this->createForm(ShopSettingsTranslationForm::class, $manager->translation($settings, $locale));

        if ($this->submit($form, $request, static fn (array $data) => $manager->saveTranslation($settings, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_shop_translation_edit', ['locale' => $locale]);
        }

        return $this->renderPage('shop/settings_translation.html.twig', [
            'settings' => $settings,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
        ]);
    }
}
