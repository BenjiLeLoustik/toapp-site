<?php

declare(strict_types=1);

namespace App\Wallet\Withdrawal;

use App\Entity\PayoutAccount;
use App\Entity\TikoWithdrawal;
use App\Entity\User;
use App\Notification\NotificationManager;
use App\Payment\Enum\PaymentMode;
use App\Payment\StripeClient;
use App\Repository\TikoWithdrawalRepository;
use App\Repository\WalletRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoFormatter;
use App\Wallet\WalletManager;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class TikoWithdrawalManager
{
    public const NOTE_MAX_LENGTH = 1000;

    private const REFERENCE = 'V-%s';

    private const RETURN_REFERENCE = '%s-R';

    private const RATE_BASE = 10000;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TikoWithdrawalRepository $withdrawals,
        private WalletRepository $wallets,
        private WalletManager $walletManager,
        private EarningsCalculator $earnings,
        private PayoutAccountManager $accounts,
        private ShopSettingsManager $settings,
        private ShopPayment $payment,
        private StripeClient $stripe,
        private TikoFormatter $formatter,
        private NotificationManager $notifications,
    ) {
    }

    public function isOpen(): bool
    {
        return $this->settings->get()->isWithdrawalsOpen() && $this->payment->isAvailable();
    }

    public function minimum(): int
    {
        return $this->settings->get()->getWithdrawalMinimum();
    }

    public function rate(): int
    {
        return $this->settings->get()->getWithdrawalFee();
    }

    public function fee(int $tikos, int $rate): int
    {
        return intdiv($tikos * $rate + intdiv(self::RATE_BASE, 2), self::RATE_BASE);
    }

    public function stripeBalance(bool $live): ?array
    {
        try {
            return $this->stripe->balance(PaymentMode::of($live), TikoFormatter::VALUE_CURRENCY);
        } catch (AppException) {
            return null;
        }
    }

    public function find(int $id): TikoWithdrawal
    {
        return $this->withdrawals->find($id) ?? throw new NotFoundException('withdrawal.not_found');
    }

    public function request(User $user, string|int|float $amount, int $expectedRate): TikoWithdrawal
    {
        $this->assertOpen();
        $account = $this->accounts->find($user);

        if ($account === null) {
            throw new BadRequestException('withdrawal.account_missing');
        }

        $this->accounts->refresh($account);

        if (!$account->isReady()) {
            throw new BadRequestException('withdrawal.account_incomplete');
        }

        $tikos = $this->formatter->toMinor($amount);
        $rate = $this->rate();

        if ($rate !== $expectedRate) {
            throw new BadRequestException('withdrawal.fee_changed');
        }

        if ($tikos < $this->minimum()) {
            throw new BadRequestException('withdrawal.minimum', ['amount' => $this->formatter->format($this->minimum(), trim: true)]);
        }

        return $this->entityManager->transactional(fn (): TikoWithdrawal => $this->create($user, $account, $tikos, $rate));
    }

    public function approve(TikoWithdrawal $withdrawal, User $author): void
    {
        $this->entityManager->transactional(function () use ($withdrawal, $author): void {
            $this->lock($withdrawal);
            $transfer = $this->transfer($withdrawal);

            if ($transfer === null) {
                $this->wallets->lockUser($withdrawal->getUser());

                if ($this->walletManager->isIndebted($withdrawal->getUser())) {
                    throw new BadRequestException('withdrawal.debt');
                }
            }

            $transfer ??= $this->stripe->createTransfer($this->mode($withdrawal), [
                'amount' => $withdrawal->getAmount(),
                'currency' => strtolower($withdrawal->getCurrency()),
                'destination' => $withdrawal->getAccountId(),
                'transfer_group' => $withdrawal->getReference(),
                'metadata' => ['reference' => $withdrawal->getReference()],
            ], $withdrawal->getReference());

            if (!is_string($transfer['id'] ?? null)) {
                throw new RuntimeException('withdrawal.stripe');
            }

            $this->withdrawals->save($withdrawal->markSent($transfer['id'], $author));
        });

        $this->notify($withdrawal);
    }

    public function reject(TikoWithdrawal $withdrawal, User $author, string $note): void
    {
        $note = mb_substr(trim($note), 0, self::NOTE_MAX_LENGTH);

        if ($note === '') {
            throw new BadRequestException('withdrawal.note_missing');
        }

        $this->entityManager->transactional(function () use ($withdrawal, $author, $note): void {
            $this->lock($withdrawal);

            if ($this->stripe->isConfigured($this->mode($withdrawal)) && $this->transfer($withdrawal) !== null) {
                throw new BadRequestException('withdrawal.already_sent');
            }

            $user = $withdrawal->getUser();
            $this->walletManager->record(
                $user,
                WalletTransactionType::WithdrawalReturn,
                $withdrawal->getTikos(),
                sprintf(self::RETURN_REFERENCE, $withdrawal->getReference()),
            );
            $this->withdrawals->save($withdrawal->markRefused($note, $author));

            if ($user->isDeleted()) {
                $this->walletManager->close($user);
            }
        });

        $this->notify($withdrawal);
    }

    private function create(User $user, PayoutAccount $account, int $tikos, int $rate): TikoWithdrawal
    {
        $this->wallets->lockUser($user);

        if ($this->withdrawals->hasPending($user)) {
            throw new BadRequestException('withdrawal.pending');
        }

        $available = $this->earnings->withdrawable($user);

        if ($tikos > $available) {
            throw new BadRequestException('withdrawal.insufficient', ['amount' => $this->formatter->format($available)]);
        }

        $withdrawal = new TikoWithdrawal(
            sprintf(self::REFERENCE, $this->walletManager->reference()),
            $account,
            $tikos,
            $this->fee($tikos, $rate),
            TikoFormatter::VALUE_CURRENCY,
        );

        if ($withdrawal->getAmount() <= 0) {
            throw new BadRequestException('wallet.invalid');
        }

        $this->walletManager->record($user, WalletTransactionType::Withdrawal, -$tikos, $withdrawal->getReference());
        $this->withdrawals->save($withdrawal);

        return $withdrawal;
    }

    private function lock(TikoWithdrawal $withdrawal): void
    {
        $this->withdrawals->lock($withdrawal);

        if (!$withdrawal->isPending()) {
            throw new BadRequestException('withdrawal.closed');
        }
    }

    private function transfer(TikoWithdrawal $withdrawal): ?array
    {
        return $this->stripe->findTransfer($this->mode($withdrawal), $withdrawal->getAccountId(), $withdrawal->getReference());
    }

    private function mode(TikoWithdrawal $withdrawal): PaymentMode
    {
        return PaymentMode::of($withdrawal->isLive());
    }

    private function assertOpen(): void
    {
        if (!$this->isOpen()) {
            throw new BadRequestException('withdrawal.closed_service');
        }
    }

    private function notify(TikoWithdrawal $withdrawal): void
    {
        if (!$withdrawal->getUser()->isDeleted()) {
            try {
                $this->notifications->withdrawalDecided($withdrawal);
            } catch (AppException) {
                return;
            }
        }
    }
}
