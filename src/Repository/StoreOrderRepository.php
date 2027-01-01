<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StoreOrder;
use App\Entity\User;
use App\Helper\StringHelper;
use App\Store\Enum\StoreOrderStatus;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class StoreOrderRepository extends AbstractRepository
{
    protected string $entityClass = StoreOrder::class;

    public function countPending(): int
    {
        return $this->count(['status' => StoreOrderStatus::Pending]);
    }

    public function lock(StoreOrder $order): void
    {
        $this->orm->getConnection()->fetchOne('SELECT `id` FROM `store_order` WHERE `id` = :id FOR UPDATE', ['id' => $order->getId()]);
        $this->orm->refresh($order);
    }

    public function createSearchQuery(string $query, ?StoreOrderStatus $status, ?DateTimeImmutable $since = null, ?User $user = null): QueryBuilder
    {
        $builder = $this->createQueryBuilder('o')
            ->leftJoin('o.user', 'u')
            ->addSelect('u')
            ->orderBy('o.id', 'DESC');

        if ($user !== null) {
            $builder->andWhere('o.user = :user')->setParameter('user', $user);
        }

        if ($query !== '') {
            $like = '%' . StringHelper::escapeLike($query) . '%';
            $ids = $this->orm->getConnection()->fetchFirstColumn(
                'SELECT DISTINCT `order_id` FROM `store_order_item` WHERE `name` LIKE :name OR `sku` LIKE :sku',
                ['name' => $like, 'sku' => $like],
            );
            $fields = 'o.reference LIKE :query OR o.couponCode LIKE :query OR o.trackingNumber LIKE :query OR o.id IN (:orders)';

            if ($user === null) {
                $fields .= " OR u.email LIKE :query OR CONCAT(u.firstName, ' ', u.lastName) LIKE :query OR CONCAT(o.firstName, ' ', o.lastName) LIKE :query OR o.cityName LIKE :query";
            }

            $builder
                ->andWhere('(' . $fields . ')')
                ->setParameter('query', $like)
                ->setParameter('orders', $ids === [] ? [0] : array_map('intval', $ids));
        }

        if ($status !== null) {
            $builder->andWhere('o.status = :status')->setParameter('status', $status->value);
        }

        if ($since !== null) {
            $builder->andWhere('o.createdAt >= :since')->setParameter('since', $since);
        }

        return $builder;
    }

    public function summary(): array
    {
        $rows = $this->orm->getConnection()->fetchAllAssociative(
            'SELECT `status`, COUNT(*) AS total, SUM(`items_total` - `discount` + `shipping_price`) AS amount FROM `store_order` GROUP BY `status`',
        );
        $counts = array_map('intval', array_column($rows, 'total', 'status'));
        $amounts = array_map('intval', array_column($rows, 'amount', 'status'));
        unset($amounts[StoreOrderStatus::Cancelled->value]);

        return [
            'pending' => $counts[StoreOrderStatus::Pending->value] ?? 0,
            'preparing' => $counts[StoreOrderStatus::Preparing->value] ?? 0,
            'shipped' => $counts[StoreOrderStatus::Shipped->value] ?? 0,
            'amount' => array_sum($amounts),
        ];
    }
}
