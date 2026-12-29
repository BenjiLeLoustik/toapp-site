<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TikoPurchase;
use App\Entity\User;
use App\Helper\StringHelper;
use App\Wallet\Purchase\Enum\PurchaseIssue;
use App\Wallet\Purchase\Enum\PurchaseStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class TikoPurchaseRepository extends AbstractRepository
{
    protected string $entityClass = TikoPurchase::class;

    public function findOneByReference(string $reference): ?TikoPurchase
    {
        return $this->findOneBy(['reference' => $reference]);
    }

    public function findOneByPayment(string $payment): ?TikoPurchase
    {
        return $this->findOneBy(['paymentId' => $payment]);
    }

    public function findOneForUser(string $reference, User $user): ?TikoPurchase
    {
        return $this->findOneBy(['reference' => $reference, 'user' => $user]);
    }

    public function findPending(User $user): array
    {
        return $this->findBy(['user' => $user, 'status' => PurchaseStatus::Pending]);
    }

    public function findToCheck(DateTimeImmutable $since, DateTimeImmutable $before, int $limit): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.status = :pending')
            ->andWhere('p.createdAt >= :since')
            ->andWhere('p.createdAt <= :before')
            ->setParameter('pending', PurchaseStatus::Pending->value)
            ->setParameter('since', $since)
            ->setParameter('before', $before)
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function findWithoutFee(int $limit): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.status = :paid')
            ->andWhere('p.paymentId IS NOT NULL')
            ->andWhere('p.stripeFee IS NULL')
            ->setParameter('paid', PurchaseStatus::Paid->value)
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getResult();
    }

    public function saveFee(TikoPurchase $purchase, int $fee): void
    {
        $this->orm->getConnection()->executeStatement(
            'UPDATE `tiko_purchase` SET `stripe_fee` = :fee WHERE `id` = :id',
            ['fee' => max(0, $fee), 'id' => $purchase->getId()],
        );
    }

    public function lock(TikoPurchase $purchase): void
    {
        $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `tiko_purchase` WHERE `id` = :id FOR UPDATE',
            ['id' => $purchase->getId()],
        );
        $this->orm->refresh($purchase);
    }

    public function createSearchQuery(string $query, ?PurchaseStatus $status, ?PurchaseIssue $issue = null, ?DateTimeImmutable $since = null): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->orderBy('p.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('(p.reference LIKE :query OR p.paymentId LIKE :query OR u.email LIKE :query OR CONCAT(u.firstName, \' \', u.lastName) LIKE :query)')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($status !== null) {
            $queryBuilder
                ->andWhere('p.status = :status')
                ->setParameter('status', $status->value);
        }

        if ($issue !== null) {
            $queryBuilder->andWhere($issue === PurchaseIssue::Refunded ? 'p.refunded > 0' : 'p.dispute IS NOT NULL');
        }

        if ($since !== null) {
            $queryBuilder->andWhere('p.createdAt >= :since')->setParameter('since', $since);
        }

        return $queryBuilder;
    }

    public function summary(bool $live): array
    {
        $row = $this->createQueryBuilder('p')
            ->select('COUNT(p.id) AS purchases', 'SUM(p.price) AS price', 'SUM(p.tikos) AS tikos', 'SUM(p.reversedTikos) AS reversed')
            ->where('p.status = :paid')
            ->andWhere('p.live = :live')
            ->setParameter('paid', PurchaseStatus::Paid->value)
            ->setParameter('live', $live)
            ->getScalarResult()[0] ?? [];

        return [
            'purchases' => (int) ($row['purchases'] ?? 0),
            'price' => (int) ($row['price'] ?? 0),
            'tikos' => (int) ($row['tikos'] ?? 0),
            'reversed' => (int) ($row['reversed'] ?? 0),
        ];
    }
}
