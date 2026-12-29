<?php

declare(strict_types=1);

namespace App\Store;

use App\Access\Enum\AdminPermission;
use App\Repository\ShopSettingsRepository;
use App\Wallet\Shop\ShopSettingsManager;
use NeoPHP\Package\Security\SecurityManagerInterface;

class StoreSettings
{
    public function __construct(
        private ShopSettingsManager $manager,
        private ShopSettingsRepository $settings,
        private SecurityManagerInterface $security,
    ) {
    }

    public function isOpen(): bool
    {
        return $this->manager->get()->isStoreOpen();
    }

    public function isTeam(): bool
    {
        return $this->security->isGranted(AdminPermission::StoreProducts->value);
    }

    public function isVisible(): bool
    {
        return $this->isOpen() || $this->isTeam();
    }

    public function setOpen(bool $open): void
    {
        $this->settings->save($this->manager->get()->setStoreOpen($open), true);
    }
}
