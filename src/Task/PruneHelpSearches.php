<?php

declare(strict_types=1);

namespace App\Task;

use App\Repository\HelpSearchRepository;
use DateTimeImmutable;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '50 3 * * *',
    name: 'help:prune',
    withoutOverlapping: true,
    overlapTtl: 300,
    description: 'Delete the help searches nobody made for one year',
)]
class PruneHelpSearches
{
    private const KEEP = '-1 year';

    public function __construct(
        private HelpSearchRepository $searches,
    ) {
    }

    public function __invoke(): void
    {
        $this->searches->deleteOlderThan(new DateTimeImmutable(self::KEEP));
    }
}
