<?php

declare(strict_types=1);

namespace App\Task;

use App\Event\Waitlist\WaitlistManager;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/10 * * * *',
    name: 'event:waitlists',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Tell the members on a waiting list that places are available',
)]
class ReleaseWaitlists
{
    public function __construct(
        private WaitlistManager $waitlist,
    ) {
    }

    public function __invoke(): void
    {
        $this->waitlist->releaseAll();
    }
}
