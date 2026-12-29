<?php

declare(strict_types=1);

namespace App\Task;

use App\Wallet\Purchase\TikoPurchaseManager;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/10 * * * *',
    name: 'shop:check-purchases',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Check the pending Tiko purchases with Stripe and add the paid Tikos, then read the Stripe fees',
)]
class CheckTikoPurchases
{
    public function __construct(
        private TikoPurchaseManager $purchases,
    ) {
    }

    public function __invoke(): void
    {
        $this->purchases->checkPending();
        $this->purchases->updateFees();
    }
}
