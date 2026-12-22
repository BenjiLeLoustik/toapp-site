<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Repository\TikoPackRepository;
use App\Repository\WalletTransactionRepository;
use App\Shared\Pagination\Paginator;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoFormatter;
use App\Wallet\WalletManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class WalletController extends BaseController
{
    #[Route('/wallet', name: 'wallet_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $transactions = $this->get(WalletTransactionRepository::class);

        return $this->renderPage('wallet/index.html.twig', [
            'balance' => $this->get(WalletManager::class)->balance($user),
            'totals' => $transactions->totals($user),
            'page' => $this->get(Paginator::class)->paginate(
                $transactions->createHistoryQuery($user),
                (int) $request->query->getString('page', '1'),
                Paginator::size($request),
            ),
            'unit' => TikoFormatter::VALUE,
            'currency' => TikoFormatter::VALUE_CURRENCY,
            'shopOpen' => $this->get(ShopSettingsManager::class)->isOpen(),
        ]);
    }

    #[Route('/wallet/shop', name: 'wallet_shop', methods: ['GET'])]
    public function shop(): Response
    {
        $settings = $this->get(ShopSettingsManager::class);
        $open = $settings->isOpen();

        return $this->renderPage('wallet/shop.html.twig', [
            'open' => $open,
            'texts' => $settings->texts(),
            'packs' => $open ? $this->get(TikoPackRepository::class)->findEnabled() : [],
            'balance' => $this->get(WalletManager::class)->balance($this->getUser()),
            'unit' => TikoFormatter::VALUE,
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }
}
