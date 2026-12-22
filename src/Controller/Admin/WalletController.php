<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Entity\User;
use App\Entity\WalletTransaction;
use App\Form\Admin\Wallet\WalletOperationForm;
use App\Repository\UserRepository;
use App\Repository\WalletRepository;
use App\Repository\WalletTransactionRepository;
use App\Shared\Pagination\Paginator;
use App\User\UserManager;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\TikoFormatter;
use App\Wallet\WalletManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/wallets', name: 'wallet_')]
#[IsGranted(AdminPermission::Wallets->value)]
class WalletController extends AdminBaseController
{
    private const FILTER_FUNDED = 'funded';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $filter = $request->query->getString('filter') === self::FILTER_FUNDED ? self::FILTER_FUNDED : '';
        $page = $this->get(Paginator::class)->paginate(
            $this->get(UserRepository::class)->createWalletQuery($query, $filter === self::FILTER_FUNDED),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('wallet/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'filter' => $filter,
            'balances' => $this->get(WalletRepository::class)->balances($page->getItems()),
            'summary' => $this->get(WalletRepository::class)->summary(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function show(Request $request, int $id): Response
    {
        $user = $this->get(UserManager::class)->find($id);
        $form = $this->createForm(WalletOperationForm::class, [
            'operation' => WalletTransactionType::Credit->value,
            'reference' => $this->wallets()->reference(),
        ]);

        if ($this->submit($form, $request, fn (array $data) => $this->adjust($user, $data))) {
            $this->addFlash('success', 'wallet.saved');

            return $this->redirectToRoute('admin_wallet_show', ['id' => $id]);
        }

        $transactions = $this->get(WalletTransactionRepository::class);

        return $this->renderPage('wallet/show.html.twig', [
            'user' => $user,
            'form' => $form,
            'balance' => $this->wallets()->balance($user),
            'totals' => $transactions->totals($user),
            'page' => $this->get(Paginator::class)->paginate(
                $transactions->createHistoryQuery($user),
                $this->pageNumber($request),
                $this->pageSize($request),
            ),
        ]);
    }

    private function adjust(User $user, array $data): void
    {
        $transaction = $this->wallets()->adjust($user, $data, $this->getUser());

        if ($transaction !== null) {
            $this->get(ActivityTracker::class)->note(changes: $this->changes($transaction));
        }
    }

    private function changes(WalletTransaction $transaction): array
    {
        $formatter = $this->get(TikoFormatter::class);

        return [
            [
                'field' => 'walletBalance',
                'old' => $formatter->format($transaction->getBalanceBefore()),
                'new' => $formatter->format($transaction->getBalanceAfter()),
            ],
            ['field' => 'reason', 'old' => null, 'new' => $transaction->getReason()],
        ];
    }

    private function wallets(): WalletManager
    {
        return $this->get(WalletManager::class);
    }
}
