<?php

declare(strict_types=1);

namespace App\Task;

use App\Alert\AlertManager;
use App\Alert\AlertMatcher;
use App\Alert\Enum\AlertFrequency;
use App\Entity\EventAlert;
use App\Notification\NotificationManager;
use App\Repository\EventAlertRepository;
use App\Repository\EventRepository;
use App\Service\FormatContext;
use DateTimeImmutable;
use DateTimeZone;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/15 * * * *',
    name: 'event:alerts',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Tell the members about the new events that match their alerts',
)]
class SendEventAlerts
{
    private const MARGIN = '-5 seconds';

    private const HISTORY = '-15 days';

    private const BATCH = 200;

    private const EVENT_LIMIT = 5000;

    private const HOURS = [8, 20];

    public function __construct(
        private EventAlertRepository $alerts,
        private EventRepository $events,
        private AlertMatcher $matcher,
        private AlertManager $manager,
        private NotificationManager $notifications,
        private FormatContext $format,
    ) {
    }

    public function __invoke(): void
    {
        $now = new DateTimeImmutable(self::MARGIN);
        $hour = (int) $now->setTimezone(new DateTimeZone($this->format->timezone()))->format('G');
        $rows = null;

        foreach (AlertFrequency::cases() as $frequency) {
            if ($frequency !== AlertFrequency::Instant && ($hour < self::HOURS[0] || $hour >= self::HOURS[1])) {
                continue;
            }

            $last = 0;

            while (($batch = $this->alerts->findDue($frequency, $now, $last, self::BATCH)) !== []) {
                $rows ??= $this->events->findPublishedSince($now->modify(self::HISTORY), $now, self::EVENT_LIMIT);

                foreach ($batch as $alert) {
                    $last = (int) $alert->getId();
                    $this->send($alert, $rows, $now);
                }
            }
        }
    }

    private function send(EventAlert $alert, array $rows, DateTimeImmutable $now): void
    {
        $events = $alert->isExpired()
            ? []
            : $this->format->forRecipient($alert->getUser(), fn (): array => $this->matcher->match($alert, $rows));

        $alert->setCheckedAt($now);

        if ($events !== []) {
            $alert->registerSending(count($events), $now);
        }

        $this->alerts->save($alert, true);

        if ($events !== []) {
            $this->notifications->alertMatched($alert, $events, $this->manager->query($alert));
        }
    }
}
