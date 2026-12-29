<?php

declare(strict_types=1);

namespace App\Store\Helper\View;

use App\Entity\User;
use App\Repository\WalletRepository;
use App\Store\CartManager;
use App\Store\StoreSettings;
use App\Wallet\Shop\ShopSettingsManager;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class StoreMenuViewHelper implements ViewFunctionInterface
{
    private ?array $menu = null;

    public function __construct(
        private StoreSettings $store,
        private ShopSettingsManager $shop,
        private CartManager $cart,
        private WalletRepository $wallets,
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'store_menu';
    }

    public function __invoke(): array
    {
        return $this->menu ??= $this->build();
    }

    private function build(): array
    {
        $user = $this->security->getUser();
        $member = $user instanceof User;
        $visible = $this->store->isVisible();

        return [
            'visible' => $visible,
            'tikos' => $this->shop->isOpen(),
            'cart' => $member && $visible ? $this->cart->quantity($user) : 0,
            'balance' => $member ? ($this->wallets->findOneByUser($user)?->getBalance() ?? 0) : 0,
        ];
    }
}
