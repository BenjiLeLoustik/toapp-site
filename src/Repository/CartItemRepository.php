<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CartItem;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class CartItemRepository extends AbstractRepository
{
    protected string $entityClass = CartItem::class;

    public function findForUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['id' => 'ASC']);
    }

    public function quantity(User $user): int
    {
        return (int) $this->orm->getConnection()->fetchOne('SELECT COALESCE(SUM(`quantity`), 0) FROM `cart_item` WHERE `user_id` = :id', ['id' => $user->getId()]);
    }
}
