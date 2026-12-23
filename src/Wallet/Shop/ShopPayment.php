<?php

declare(strict_types=1);

namespace App\Wallet\Shop;

use App\Access\Enum\AdminPermission;
use App\Payment\Enum\PaymentMode;
use App\Payment\StripeClient;
use NeoPHP\Package\Security\SecurityManagerInterface;

class ShopPayment
{
    public function __construct(
        private ShopSettingsManager $settings,
        private StripeClient $stripe,
        private SecurityManagerInterface $security,
    ) {
    }

    public function mode(): PaymentMode
    {
        return $this->settings->get()->getPaymentMode();
    }

    public function isLive(): bool
    {
        return $this->mode()->isLive();
    }

    public function isConfigured(): bool
    {
        return $this->stripe->isConfigured($this->mode());
    }

    public function isAvailable(): bool
    {
        return $this->isConfigured() && ($this->isLive() || $this->security->isGranted(AdminPermission::Wallets->value));
    }

    public function statuses(): array
    {
        return array_map(fn (PaymentMode $mode): array => [
            'mode' => $mode,
            'key' => $this->stripe->keyState($mode),
            'webhook' => $this->stripe->webhookState($mode),
        ], PaymentMode::cases());
    }
}
