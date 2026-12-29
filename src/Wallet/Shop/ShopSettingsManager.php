<?php

declare(strict_types=1);

namespace App\Wallet\Shop;

use App\Entity\ShopSettings;
use App\Helper\MoneyHelper;
use App\Payment\Enum\PaymentMode;
use App\Repository\ShopSettingsRepository;
use App\Wallet\TikoFormatter;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ShopSettingsManager
{
    private const RATE_DECIMALS = 2;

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
            'boostsOpen' => $settings->isBoostsOpen(),
            'withdrawalsOpen' => $settings->isWithdrawalsOpen(),
            'withdrawalMinimum' => MoneyHelper::fromMinor($settings->getWithdrawalMinimum(), TikoFormatter::DECIMALS),
            'withdrawalDelay' => $settings->getWithdrawalDelay(),
            'withdrawalFee' => MoneyHelper::fromMinor($settings->getWithdrawalFee(), self::RATE_DECIMALS),
            'vatRate' => MoneyHelper::fromMinor($settings->getVatRate(), self::RATE_DECIMALS),
            'taxRate' => MoneyHelper::fromMinor($settings->getTaxRate(), self::RATE_DECIMALS),
        ];
    }

    public function update(ShopSettings $settings, array $data): void
    {
        $this->settings->save(
            $settings
                ->setShopOpen((bool) $data['shopOpen'])
                ->setPaymentMode(PaymentMode::from((string) $data['paymentMode']))
                ->setBoostsOpen((bool) $data['boostsOpen'])
                ->setWithdrawalsOpen((bool) $data['withdrawalsOpen'])
                ->setWithdrawalMinimum(MoneyHelper::toMinor($data['withdrawalMinimum'], TikoFormatter::DECIMALS))
                ->setWithdrawalDelay((int) $data['withdrawalDelay'])
                ->setWithdrawalFee(MoneyHelper::toMinor($data['withdrawalFee'], self::RATE_DECIMALS))
                ->setVatRate(MoneyHelper::toMinor($data['vatRate'], self::RATE_DECIMALS))
                ->setTaxRate(MoneyHelper::toMinor($data['taxRate'], self::RATE_DECIMALS)),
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
