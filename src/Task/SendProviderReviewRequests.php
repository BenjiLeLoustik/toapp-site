<?php

declare(strict_types=1);

namespace App\Task;

use App\Notification\NotificationManager;
use App\Repository\ServiceRequestRepository;
use DateTimeImmutable;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '10,40 * * * *',
    name: 'provider:review-requests',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Invite the organizers to review the providers of a finished event',
)]
class SendProviderReviewRequests
{
    private const RECENT = '-7 days';

    private const BATCH = 200;

    public function __construct(
        private ServiceRequestRepository $requests,
        private NotificationManager $notifications,
    ) {
    }

    public function __invoke(): void
    {
        foreach ($this->requests->findToReview(new DateTimeImmutable(), new DateTimeImmutable(self::RECENT), self::BATCH) as $request) {
            $this->requests->save($request->markReviewRequested(), true);
            $this->notifications->providerReviewRequested($request);
        }
    }
}
