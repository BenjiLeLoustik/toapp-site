<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\Wallet\WithdrawalForm;
use App\Repository\TikoWithdrawalRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Pagination\Paginator;
use App\Shared\Translation\ExceptionTranslator;
use App\Wallet\Enum\HistoryPeriod;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoFormatter;
use App\Wallet\Withdrawal\EarningsCalculator;
use App\Wallet\Withdrawal\Enum\WithdrawalStatus;
use App\Wallet\Withdrawal\PayoutAccountManager;
use App\Wallet\Withdrawal\TikoWithdrawalManager;
use Closure;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\RedirectResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[Route('/wallet/withdraw', name: 'wallet_')]
#[IsGranted('IS_AUTHENTICATED')]
class WithdrawalController extends BaseController
{
    public const CSRF_ID = 'wallet_payout';

    #[Route('', name: 'withdraw', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        TikoWithdrawalManager $withdrawals,
        TikoWithdrawalRepository $repository,
        PayoutAccountManager $accounts,
        EarningsCalculator $earnings,
    ): Response {
        $user = $this->getUser();
        $delay = $this->get(ShopSettingsManager::class)->get()->getWithdrawalDelay();
        $form = $this->createForm(WithdrawalForm::class, ['rate' => (string) $withdrawals->rate()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                $withdrawals->request($user, $data['amount'], (int) $data['rate']);
                $this->addFlash('success', 'wallet.withdraw.requested');

                return $this->redirectToRoute('wallet_withdraw');
            } catch (AppException $exception) {
                $form->get('amount')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        $query = trim($request->query->getString('q'));
        $status = WithdrawalStatus::tryFrom($request->query->getString('status'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));

        return $this->renderPage('wallet/withdraw.html.twig', [
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => WithdrawalStatus::cases(),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
            'form' => $form,
            'open' => $withdrawals->isOpen(),
            'live' => $this->get(ShopPayment::class)->isLive(),
            'account' => $accounts->current($user),
            'country' => $accounts->country($user),
            'earnings' => $earnings->overview($user),
            'delay' => $delay,
            'minimum' => $withdrawals->minimum(),
            'rate' => $withdrawals->rate(),
            'pending' => $repository->hasPending($user),
            'unit' => TikoFormatter::VALUE,
            'currency' => TikoFormatter::VALUE_CURRENCY,
            'page' => $this->get(Paginator::class)->paginate(
                $repository->createHistoryQuery($user, $query, $status, $period?->since()),
                (int) $request->query->getString('page', '1'),
                Paginator::size($request),
            ),
        ]);
    }

    #[Route('/account', name: 'payout_start', methods: ['POST'])]
    public function start(Request $request, TikoWithdrawalManager $withdrawals, PayoutAccountManager $accounts): Response
    {
        return $this->leave($request, function () use ($withdrawals, $accounts): string {
            if (!$withdrawals->isOpen()) {
                throw new BadRequestException('withdrawal.closed_service');
            }

            return $accounts->start($this->getUser());
        });
    }

    #[Route('/dashboard', name: 'payout_dashboard', methods: ['POST'])]
    public function dashboard(Request $request, PayoutAccountManager $accounts): Response
    {
        return $this->leave($request, fn (): string => $accounts->dashboard($this->getUser()));
    }

    #[Route('/account/resume', name: 'payout_resume', methods: ['GET'])]
    public function resume(PayoutAccountManager $accounts): Response
    {
        return $this->redirectTo(fn (): string => $accounts->resume($this->getUser()));
    }

    #[Route('/account/return', name: 'payout_return', methods: ['GET'])]
    public function returned(PayoutAccountManager $accounts): Response
    {
        $account = $accounts->find($this->getUser());

        if ($account !== null) {
            try {
                $accounts->refresh($account);
                $this->addFlash(...match (true) {
                    $account->isReady() => ['success', 'wallet.withdraw.account_ready'],
                    $account->isSubmitted() => ['success', 'wallet.withdraw.account_checking'],
                    default => ['danger', $this->get(TranslationManagerInterface::class)->translate('wallet.withdraw.account_waiting')],
                });
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }
        }

        return $this->redirectToRoute('wallet_withdraw');
    }

    private function leave(Request $request, Closure $url): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute('wallet_withdraw');
        }

        return $this->redirectTo($url);
    }

    private function redirectTo(Closure $url): Response
    {
        try {
            return new RedirectResponse($url(), 303, ['Cache-Control' => 'no-store']);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));

            return $this->redirectToRoute('wallet_withdraw');
        }
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
