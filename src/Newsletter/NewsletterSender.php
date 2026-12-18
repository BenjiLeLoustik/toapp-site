<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Entity\Newsletter;
use App\Newsletter\Enum\DeliveryStatus;
use App\Repository\NewsletterDeliveryRepository;
use App\Repository\NewsletterRepository;
use App\Repository\NewsletterSubscriberRepository;
use App\Shared\Exception\BadRequestException;

class NewsletterSender
{
    private const BATCH_SIZE = 20;

    private const BATCH_SECONDS = 10;

    private const MAX_CONSECUTIVE_FAILURES = 3;

    public function __construct(
        private NewsletterRepository $newsletters,
        private NewsletterDeliveryRepository $deliveries,
        private NewsletterSubscriberRepository $subscribers,
        private NewsletterMailer $mailer,
    ) {
    }

    public function start(Newsletter $newsletter): void
    {
        if (!$newsletter->isDraft()) {
            throw new BadRequestException('newsletter.locked');
        }

        if ($this->subscribers->countActive() === 0) {
            throw new BadRequestException('newsletter.no_subscriber');
        }

        $this->deliveries->enqueue($newsletter);
        $this->newsletters->save($newsletter->start(), true);
    }

    public function retry(Newsletter $newsletter): void
    {
        if ($newsletter->isDraft() || $this->deliveries->retryFailed($newsletter) === 0) {
            throw new BadRequestException('newsletter.nothing_to_retry');
        }

        $this->newsletters->save($newsletter->start(), true);
    }

    public function progress(Newsletter $newsletter): array
    {
        $counts = $this->deliveries->countByStatus($newsletter);
        $done = $counts['total'] - $counts['pending'];

        return [
            ...$counts,
            'percent' => $counts['total'] === 0 ? 100 : intdiv($done * 100, $counts['total']),
        ];
    }

    public function sendBatch(Newsletter $newsletter): array
    {
        if (!$this->deliveries->lock($newsletter)) {
            throw new BadRequestException('newsletter.busy');
        }

        try {
            $blocked = $newsletter->isSending() && !$this->deliver($newsletter);
            $progress = $this->progress($newsletter);

            if ($newsletter->isSending() && $progress['pending'] === 0) {
                $this->newsletters->save($newsletter->finish(), true);
            }

            return [...$progress, 'finished' => !$newsletter->isSending(), 'blocked' => $blocked && $newsletter->isSending()];
        } finally {
            $this->deliveries->unlock($newsletter);
        }
    }

    private function deliver(Newsletter $newsletter): bool
    {
        $deadline = microtime(true) + self::BATCH_SECONDS;
        $failures = 0;

        foreach ($this->deliveries->findPending($newsletter, self::BATCH_SIZE) as $delivery) {
            $subscriber = $delivery->getSubscriber();

            if ($subscriber === null || !$subscriber->isSubscribed()) {
                $this->deliveries->delete($delivery, true);

                continue;
            }

            $this->deliveries->save($delivery->setStatus(DeliveryStatus::Failed), true);

            if ($this->mailer->send($newsletter, $subscriber)) {
                $this->deliveries->save($delivery->setStatus(DeliveryStatus::Sent), true);
                $failures = 0;
            } elseif (++$failures >= self::MAX_CONSECUTIVE_FAILURES) {
                return false;
            }

            if (microtime(true) >= $deadline) {
                break;
            }
        }

        return true;
    }
}
