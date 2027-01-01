<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StoreCoupon;
use App\Entity\User;
use App\Helper\StringHelper;
use App\Store\Coupon\Enum\StoreCouponState;
use App\Store\Coupon\Enum\StoreCouponType;
use App\Store\Enum\StoreOrderStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class StoreCouponRepository extends AbstractRepository
{
    protected string $entityClass = StoreCoupon::class;

    public function findByCode(string $code): ?StoreCoupon
    {
        return $this->findOneBy(['code' => StoreCoupon::normalize($code)]);
    }

    public function lock(string $code): void
    {
        $id = $this->orm->getConnection()->fetchOne(
            'SELECT `id` FROM `store_coupon` WHERE `code` = :code FOR UPDATE',
            ['code' => StoreCoupon::normalize($code)],
        );
        $coupon = $id ? $this->find((int) $id) : null;

        if ($coupon !== null) {
            $this->orm->refresh($coupon);
        }
    }

    public function createSearchQuery(string $query, ?StoreCouponType $type, ?StoreCouponState $state): QueryBuilder
    {
        $builder = $this->createQueryBuilder('c')->orderBy('c.id', 'DESC');

        if ($query !== '') {
            $builder->andWhere('c.code LIKE :query')->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($type !== null) {
            $builder->andWhere('c.type = :type')->setParameter('type', $type->value);
        }

        if ($state !== null) {
            $builder->andWhere('c.enabled = :enabled')->setParameter('enabled', $state !== StoreCouponState::Disabled);
        }

        if (in_array($state, [StoreCouponState::Active, StoreCouponState::Scheduled, StoreCouponState::Expired], true)) {
            $builder
                ->andWhere(match ($state) {
                    StoreCouponState::Scheduled => 'c.startsAt > :now',
                    StoreCouponState::Expired => 'c.expiresAt < :now',
                    default => '(c.startsAt IS NULL OR c.startsAt <= :now) AND (c.expiresAt IS NULL OR c.expiresAt >= :now)',
                })
                ->setParameter('now', new DateTimeImmutable());
        }

        if (in_array($state, [StoreCouponState::Active, StoreCouponState::Exhausted], true)) {
            $ids = $this->exhausted();

            if ($state === StoreCouponState::Exhausted) {
                $builder->andWhere('c.id IN (:exhausted)')->setParameter('exhausted', $ids === [] ? [0] : $ids);
            } elseif ($ids !== []) {
                $builder->andWhere('c.id NOT IN (:exhausted)')->setParameter('exhausted', $ids);
            }
        }

        return $builder;
    }

    public function uses(array $coupons, ?User $user = null): array
    {
        $ids = array_map(static fn (StoreCoupon $coupon): int => (int) $coupon->getId(), $coupons);

        if ($ids === []) {
            return [];
        }

        $sql = sprintf('SELECT `coupon_id`, COUNT(*) AS total FROM `store_order` WHERE `coupon_id` IN (%s) AND `status` <> :cancelled', implode(', ', $ids));
        $parameters = ['cancelled' => StoreOrderStatus::Cancelled->value];

        if ($user !== null) {
            $sql .= ' AND `user_id` = :user';
            $parameters['user'] = $user->getId();
        }

        $rows = $this->orm->getConnection()->fetchAllAssociative($sql . ' GROUP BY `coupon_id`', $parameters);

        return array_map('intval', array_column($rows, 'total', 'coupon_id'));
    }

    public function summary(): array
    {
        $row = $this->orm->getConnection()->fetchAllAssociative(
            'SELECT COUNT(*) AS uses, COALESCE(SUM(`discount`), 0) AS amount FROM `store_order` WHERE `coupon_code` IS NOT NULL AND `status` <> :cancelled',
            ['cancelled' => StoreOrderStatus::Cancelled->value],
        )[0];

        return ['uses' => (int) $row['uses'], 'amount' => (int) $row['amount']];
    }

    private function exhausted(): array
    {
        return array_map('intval', $this->orm->getConnection()->fetchFirstColumn(
            'SELECT c.`id` FROM `store_coupon` c WHERE c.`max_uses` IS NOT NULL AND c.`max_uses` <= (SELECT COUNT(*) FROM `store_order` o WHERE o.`coupon_id` = c.`id` AND o.`status` <> :cancelled)',
            ['cancelled' => StoreOrderStatus::Cancelled->value],
        ));
    }
}
