<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Repository\TikoPackRepository;
use App\Repository\TikoWithdrawalRepository;
use App\Repository\WalletTransactionRepository;
use App\Shared\Exception\AppException;
use App\Shared\Pagination\Paginator;
use App\Shared\Translation\ExceptionTranslator;
use App\Wallet\Purchase\TikoPurchaseManager;
use App\Wallet\Purchase\TikoReceipt;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoFormatter;
use App\Wallet\WalletManager;
use App\Wallet\Withdrawal\EarningsCalculator;
use App\Wallet\Withdrawal\TikoWithdrawalManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\RedirectResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[IsGranted('IS_AUTHENTICATED')]
class WalletController extends BaseController
{
    public const CSRF_ID = 'wallet_shop';

    #[Route('/wallet', name: 'wallet_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $transactions = $this->get(WalletTransactionRepository::class);
        $withdrawable = $this->get(TikoWithdrawalManager::class)->isOpen() || $this->get(TikoWithdrawalRepository::class)->count(['user' => $user]) > 0;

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
            'withdrawable' => $withdrawable ? $this->get(EarningsCalculator::class)->withdrawable($user) : null,
        ]);
    }

    #[Route('/wallet/shop', name: 'wallet_shop', methods: ['GET'])]
    public function shop(): Response
    {
        $settings = $this->get(ShopSettingsManager::class);
        $payment = $this->get(ShopPayment::class);
        $open = $settings->isOpen();

        return $this->renderPage('wallet/shop.html.twig', [
            'open' => $open,
            'texts' => $settings->texts(),
            'payable' => $payment->isAvailable(),
            'live' => $payment->isLive(),
            'packs' => $open ? $this->get(TikoPackRepository::class)->findEnabled() : [],
            'balance' => $this->get(WalletManager::class)->balance($this->getUser()),
            'unit' => TikoFormatter::VALUE,
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/wallet/shop/{id}', name: 'wallet_buy', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function buy(Request $request, int $id, TikoPurchaseManager $purchases): Response
    {
        $translator = $this->get(ExceptionTranslator::class);

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $translator->translate(null));

            return $this->redirectToRoute('wallet_shop');
        }

        try {
            return new RedirectResponse(
                $purchases->start($this->getUser(), $id, (int) $request->request->getString('price')),
                303,
                ['Cache-Control' => 'no-store'],
            );
        } catch (AppException $exception) {
            $this->addFlash('danger', $translator->translate($exception));

            return $this->redirectToRoute('wallet_shop');
        }
    }

    #[Route('/wallet/purchases/{reference}/return', name: 'wallet_purchase_return', methods: ['GET'], requirements: ['reference' => TikoPurchaseManager::REFERENCE_PATTERN])]
    public function returned(string $reference, TikoPurchaseManager $purchases): Response
    {
        $purchase = $purchases->find($this->getUser(), $reference);

        try {
            $purchases->refresh($purchase);
        } catch (AppException) {
        }

        $this->addFlash('success', $purchase->isPaid() ? 'wallet.shop.paid' : 'wallet.shop.confirming');

        return $this->redirectToRoute('wallet_index');
    }

    #[Route('/wallet/purchases/{reference}/receipt', name: 'wallet_purchase_receipt', methods: ['GET'], requirements: ['reference' => TikoPurchaseManager::REFERENCE_PATTERN])]
    public function receipt(string $reference, TikoPurchaseManager $purchases, TikoReceipt $receipt): Response
    {
        return $receipt->response($purchases->find($this->getUser(), $reference));
    }

    #[Route('/wallet/purchases/{reference}/cancel', name: 'wallet_purchase_cancel', methods: ['GET'], requirements: ['reference' => TikoPurchaseManager::REFERENCE_PATTERN])]
    public function cancelled(string $reference, TikoPurchaseManager $purchases): Response
    {
        $purchases->find($this->getUser(), $reference);
        $this->addFlash('danger', $this->get(TranslationManagerInterface::class)->translate('wallet.shop.payment_cancelled'));

        return $this->redirectToRoute('wallet_shop');
    }
}
