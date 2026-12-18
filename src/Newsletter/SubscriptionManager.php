<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Entity\Locality;
use App\Entity\NewsletterSubscriber;
use App\Repository\NewsletterSubscriberRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use DateTimeImmutable;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class SubscriptionManager
{
    private const DAILY_LIMIT = 10;

    public function __construct(
        private NewsletterSubscriberRepository $subscribers,
        private NewsletterMailer $mailer,
        private TranslationManagerInterface $translator,
        #[Autowire(config: 'framework.app.secret')]
        private string $secret,
    ) {
    }

    public function get(int $id): NewsletterSubscriber
    {
        return $this->subscribers->find($id) ?? throw new NotFoundException('newsletter.subscriber_not_found');
    }

    public function find(string $token): NewsletterSubscriber
    {
        return $this->subscribers->findOneByToken($token) ?? throw new NotFoundException('newsletter.link_invalid');
    }

    public function subscribe(string $email, ?string $ip, ?Locality $locality = null): void
    {
        $subscriber = $this->subscribers->findOneByEmail($email);

        if ($subscriber !== null && $subscriber->getLocality() === null && $locality !== null) {
            $subscriber->setLocality($locality);
        }

        if ($subscriber?->isSubscribed()) {
            $this->subscribers->save($subscriber, true);

            return;
        }

        if ($subscriber === null) {
            $hash = $ip === null ? null : hash_hmac('sha256', $ip, $this->secret);

            if ($hash !== null && $this->subscribers->countSince($hash, new DateTimeImmutable('-1 day')) >= self::DAILY_LIMIT) {
                throw new BadRequestException('newsletter.too_many');
            }

            $subscriber = (new NewsletterSubscriber())
                ->setEmail($email)
                ->setSourceHash($hash)
                ->setLocality($locality);
        }

        $this->activate($subscriber);
    }

    public function resubscribe(NewsletterSubscriber $subscriber): void
    {
        if (!$subscriber->isSubscribed()) {
            $this->activate($subscriber);
        }
    }

    public function changeLocality(NewsletterSubscriber $subscriber, ?Locality $locality): void
    {
        $this->subscribers->save($subscriber->setLocality($locality), true);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): void
    {
        $this->subscribers->save($subscriber->unsubscribe(), true);
    }

    public function delete(NewsletterSubscriber $subscriber): void
    {
        $this->subscribers->delete($subscriber, true);
    }

    private function activate(NewsletterSubscriber $subscriber): void
    {
        $this->subscribers->save($subscriber->setLocale($this->translator->getLocale())->subscribe(), true);

        if (!$this->mailer->welcome($subscriber)) {
            throw new RuntimeException('newsletter.welcome_not_sent');
        }
    }
}
