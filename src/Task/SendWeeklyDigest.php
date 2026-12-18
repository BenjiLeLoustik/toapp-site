<?php

declare(strict_types=1);

namespace App\Task;

use App\Newsletter\WeeklyDigest;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/10 * * * *',
    name: 'newsletter:digest',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Send the weekly selection of events to the newsletter subscribers from Thursday 8:00',
)]
class SendWeeklyDigest
{
    public function __construct(
        private WeeklyDigest $digest,
    ) {
    }

    public function __invoke(): void
    {
        $this->digest->sendDue();
    }
}
