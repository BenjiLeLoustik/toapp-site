<?php

declare(strict_types=1);

namespace App\Store\Helper\View;

use App\Repository\StoreOrderRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingStoreOrdersViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private StoreOrderRepository $orders,
    ) {
    }

    public function getName(): string
    {
        return 'pending_store_orders';
    }

    public function __invoke(): int
    {
        return $this->orders->countPending();
    }
}
