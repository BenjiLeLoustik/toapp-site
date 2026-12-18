<?php

declare(strict_types=1);

namespace App\Task;

use App\Repository\UserNotificationRepository;
use DateTimeImmutable;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '40 3 * * *',
    name: 'notifications:prune',
    withoutOverlapping: true,
    overlapTtl: 300,
    description: 'Delete the site notifications older than six months',
)]
class PruneNotifications
{
    private const KEEP = '-6 months';

    public function __construct(
        private UserNotificationRepository $notifications,
    ) {
    }

    public function __invoke(): void
    {
        $this->notifications->deleteOlderThan(new DateTimeImmutable(self::KEEP));
    }
}
