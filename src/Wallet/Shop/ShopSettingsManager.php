<?php

declare(strict_types=1);

namespace App\Wallet\Shop;

use App\Entity\ShopSettings;
use App\Payment\Enum\PaymentMode;
use App\Repository\ShopSettingsRepository;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ShopSettingsManager
{
    public function __construct(
        private ShopSettingsRepository $settings,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function get(): ShopSettings
    {
        return $this->settings->current() ?? new ShopSettings();
    }

    public function isOpen(): bool
    {
        return $this->get()->isShopOpen();
    }

    public function data(ShopSettings $settings): array
    {
        return [
            'shopOpen' => $settings->isShopOpen(),
            'paymentMode' => $settings->getPaymentMode()->value,
        ];
    }

    public function update(ShopSettings $settings, array $data): void
    {
        $this->settings->save(
            $settings
                ->setShopOpen((bool) $data['shopOpen'])
                ->setPaymentMode(PaymentMode::from((string) $data['paymentMode'])),
            true,
        );
    }

    public function translation(ShopSettings $settings, string $locale): array
    {
        $translation = $settings->getTranslation($locale);

        return [
            'shopTitle' => $translation?->getShopTitle(),
            'shopLead' => $translation?->getShopLead(),
            'shopNotice' => $translation?->getShopNotice(),
            'shopClosedMessage' => $translation?->getShopClosedMessage(),
        ];
    }

    public function saveTranslation(ShopSettings $settings, string $locale, array $data): void
    {
        $settings->getOrCreateTranslation($locale)
            ->setShopTitle($data['shopTitle'] ?? null)
            ->setShopLead($data['shopLead'] ?? null)
            ->setShopNotice($data['shopNotice'] ?? null)
            ->setShopClosedMessage($data['shopClosedMessage'] ?? null);
        $this->settings->save($settings, true);
    }

    public function texts(): array
    {
        $translation = $this->get()->translate($this->translator->getLocale());

        return [
            'title' => $translation?->getShopTitle() ?? $this->translator->translate('wallet.shop.title'),
            'lead' => $translation?->getShopLead() ?? $this->translator->translate('wallet.shop.lead'),
            'notice' => $translation?->getShopNotice(),
            'closed' => $translation?->getShopClosedMessage() ?? $this->translator->translate('wallet.shop.closed_text'),
        ];
    }
}
