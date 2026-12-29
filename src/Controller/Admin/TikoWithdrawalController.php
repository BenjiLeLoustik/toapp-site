<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Payment\StripeClient;
use App\Repository\TikoWithdrawalRepository;
use App\Repository\WalletTransactionRepository;
use App\Shared\Pagination\Paginator;
use App\Wallet\Enum\HistoryPeriod;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\TikoFormatter;
use App\Wallet\WalletManager;
use App\Wallet\Withdrawal\Enum\WithdrawalStatus;
use App\Wallet\Withdrawal\TikoWithdrawalManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/tiko-withdrawals', name: 'tiko_withdrawal_')]
#[IsGranted(AdminPermission::TikoWithdrawals->value)]
class TikoWithdrawalController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, TikoWithdrawalRepository $withdrawals, ShopPayment $payment): Response
    {
        $query = trim($request->query->getString('q'));
        $status = WithdrawalStatus::tryFrom($request->query->getString('status'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));
        $page = $this->get(Paginator::class)->paginate(
            $withdrawals->createSearchQuery($query, $status, $period?->since()),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('tiko_withdrawal/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => WithdrawalStatus::cases(),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
            'summary' => $withdrawals->summary($payment->isLive()),
            'funds' => $this->withdrawals()->stripeBalance($payment->isLive()),
            'live' => $payment->isLive(),
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id, StripeClient $stripe, WalletManager $wallets, WalletTransactionRepository $transactions): Response
    {
        $withdrawal = $this->withdrawals()->find($id);
        $transfer = $withdrawal->getTransferId();

        return $this->renderPage('tiko_withdrawal/show.html.twig', [
            'withdrawal' => $withdrawal,
            'funds' => $withdrawal->isPending() ? $this->withdrawals()->stripeBalance($withdrawal->isLive()) : null,
            'balance' => $wallets->balance($withdrawal->getUser()),
            'sales' => $transactions->totalSales($withdrawal->getUser()),
            'accountUrl' => $stripe->accountUrl($withdrawal->getAccountId(), $withdrawal->isLive()),
            'transferUrl' => $transfer === null ? null : $stripe->transferUrl($transfer, $withdrawal->isLive()),
        ]);
    }

    #[Route('/{id}/approve', name: 'approve', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function approve(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'tiko_withdrawal.approved',
            fn () => $this->withdrawals()->approve($this->withdrawals()->find($id), $this->getUser()),
            'admin_tiko_withdrawal_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/reject', name: 'reject', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reject(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'tiko_withdrawal.rejected',
            fn () => $this->withdrawals()->reject($this->withdrawals()->find($id), $this->getUser(), $request->request->getString('note')),
            'admin_tiko_withdrawal_show',
            ['id' => $id],
        );
    }

    private function withdrawals(): TikoWithdrawalManager
    {
        return $this->get(TikoWithdrawalManager::class);
    }
}
