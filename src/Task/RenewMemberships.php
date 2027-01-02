<?php

declare(strict_types=1);

namespace App\Task;

use App\Membership\MembershipManager;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/15 * * * *',
    name: 'membership:renew',
    withoutOverlapping: true,
    overlapTtl: 900,
    description: 'Renew or end the memberships that reach their end date',
)]
class RenewMemberships
{
    public function __construct(
        private MembershipManager $memberships,
    ) {
    }

    public function __invoke(): void
    {
        $this->memberships->process();
    }
}
