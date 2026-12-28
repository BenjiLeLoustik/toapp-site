<?php

declare(strict_types=1);

namespace App\Wallet;

use App\Entity\User;
use App\Entity\Wallet;
use App\Entity\WalletTransaction;
use App\Helper\StringHelper;
use App\Notification\NotificationManager;
use App\Repository\WalletRepository;
use App\Repository\WalletTransactionRepository;
use App\Shared\Exception\BadRequestException;
use App\Wallet\Enum\WalletTransactionType;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class WalletManager
{
    private const REFERENCE_BYTES = 5;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private WalletRepository $wallets,
        private WalletTransactionRepository $transactions,
        private NotificationManager $notifications,
        private TikoFormatter $formatter,
    ) {
    }

    public function balance(User $user): int
    {
        return $this->wallets->findOneByUser($user)?->getBalance() ?? 0;
    }

    public function isIndebted(User $user): bool
    {
        $wallet = $this->wallets->findOneByUser($user);

        return $wallet !== null && $this->wallets->lockedBalance($wallet) < 0;
    }

    public function hasHistory(User $user): bool
    {
        return $this->transactions->countForUser($user) > 0;
    }

    public function reference(): string
    {
        return strtoupper(StringHelper::token(self::REFERENCE_BYTES));
    }

    public function adjust(User $user, array $data, User $author): ?WalletTransaction
    {
        $type = WalletTransactionType::from((string) $data['operation']);
        $amount = $this->formatter->toMinor($data['amount']);

        if ($amount <= 0 || !in_array($type, WalletTransactionType::manual(), true)) {
            throw new BadRequestException('wallet.invalid');
        }

        $transaction = $this->apply(
            $user,
            $type,
            $type === WalletTransactionType::Credit ? $amount : -$amount,
            (string) $data['reference'],
            trim((string) $data['reason']),
            $author,
        );

        if ($transaction !== null) {
            $this->notifications->walletChanged($transaction);
        }

        return $transaction;
    }

    public function record(User $user, WalletTransactionType $type, int $amount, string $reference, ?string $reason = null): ?WalletTransaction
    {
        return $this->apply($user, $type, $amount, $reference, $reason);
    }

    public function close(User $user): void
    {
        $balance = $this->balance($user);

        if ($balance > 0) {
            $this->apply($user, WalletTransactionType::Closure, -$balance, $this->reference());
        }
    }

    private function apply(
        User $user,
        WalletTransactionType $type,
        int $amount,
        string $reference,
        ?string $reason = null,
        ?User $author = null,
    ): ?WalletTransaction {
        return $this->entityManager->transactional(function () use ($user, $type, $amount, $reference, $reason, $author): ?WalletTransaction {
            $this->wallets->lockUser($user);
            $existing = $this->transactions->findOneByReference($reference);

            if ($existing !== null) {
                $this->assertSame($existing, $user, $amount, $reason);

                return null;
            }

            $wallet = $this->wallets->findOneByUser($user);
            $before = $wallet === null ? 0 : $this->wallets->lockedBalance($wallet);
            $balance = $before + $amount;

            if ($balance < 0 && $amount < 0 && !$type->allowsDebt()) {
                throw new BadRequestException('wallet.insufficient', ['balance' => $this->formatter->format($before)]);
            }

            if ($wallet === null) {
                $wallet = new Wallet($user);
                $this->wallets->save($wallet, true);
            }

            $this->wallets->updateBalance($wallet, $balance);
            $transaction = new WalletTransaction($wallet, $reference, $type, $amount, $balance, $reason, $author);
            $this->entityManager->persist($transaction);

            return $transaction;
        });
    }

    private function assertSame(WalletTransaction $transaction, User $user, int $amount, ?string $reason): void
    {
        if (
            $transaction->getWallet()?->getUser()?->getId() !== $user->getId()
            || $transaction->getAmount() !== $amount
            || $transaction->getReason() !== $reason
        ) {
            throw new BadRequestException('wallet.already_recorded');
        }
    }
}
