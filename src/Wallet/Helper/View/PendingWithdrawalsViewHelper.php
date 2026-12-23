<?php

declare(strict_types=1);

namespace App\Wallet\Helper\View;

use App\Repository\TikoWithdrawalRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingWithdrawalsViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private TikoWithdrawalRepository $withdrawals,
    ) {
    }

    public function getName(): string
    {
        return 'pending_withdrawals';
    }

    public function __invoke(): int
    {
        return $this->withdrawals->countPending();
    }
}
