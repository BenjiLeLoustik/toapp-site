<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StoreOrderItem;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class StoreOrderItemRepository extends AbstractRepository
{
    protected string $entityClass = StoreOrderItem::class;
}
