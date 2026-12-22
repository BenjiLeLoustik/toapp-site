<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\Wallet;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WalletRepository extends AbstractRepository
{
    protected string $entityClass = Wallet::class;

    public function findOneByUser(User $user): ?Wallet
    {
        return $this->findOneBy(['user' => $user]);
    }

    public function lockUser(User $user): void
    {
        $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `user` WHERE `id` = :id FOR UPDATE',
            ['id' => $user->getId()],
        );
    }

    public function lockedBalance(Wallet $wallet): int
    {
        return (int) $this->orm->getConnection()->fetchOne(
            'SELECT `balance` FROM `wallet` WHERE `id` = :id FOR UPDATE',
            ['id' => $wallet->getId()],
        );
    }

    public function updateBalance(Wallet $wallet, int $balance): void
    {
        $this->orm->getConnection()->executeStatement(
            'UPDATE `wallet` SET `balance` = :balance, `updated_at` = :date WHERE `id` = :id',
            ['balance' => $balance, 'date' => (new DateTimeImmutable())->format('Y-m-d H:i:s'), 'id' => $wallet->getId()],
        );
        $this->orm->refresh($wallet);
    }

    public function balances(array $users): array
    {
        if ($users === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('w')
            ->select('w.user AS user', 'w.balance AS balance')
            ->where('w.user IN (:users)')
            ->setParameter('users', array_map(static fn (User $user): int => (int) $user->getId(), $users))
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'balance', 'user'));
    }

    public function summary(): array
    {
        $row = $this->createQueryBuilder('w')
            ->select('COUNT(w.id) AS wallets', 'SUM(w.balance) AS balance')
            ->where('w.balance > 0')
            ->getScalarResult()[0] ?? [];

        return ['wallets' => (int) ($row['wallets'] ?? 0), 'balance' => (int) ($row['balance'] ?? 0)];
    }
}
