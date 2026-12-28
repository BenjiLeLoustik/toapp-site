<?php

declare(strict_types=1);

namespace App\Pwa;

use App\Entity\User;
use App\Shared\Exception\BadRequestException;
use NeoPHP\Package\Notifier\Exception\NotifierException;
use NeoPHP\Package\Notifier\Model\Recipient;
use NeoPHP\Package\Notifier\NotifierManagerInterface;
use NeoPHP\Package\Notifier\Storage\NotificationStore;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class PushDevices
{
    private const LIMIT = 10;

    private const ENDPOINT_MAX_LENGTH = 1000;

    private const SERVICES = ['googleapis.com', 'google.com', 'mozilla.com', 'windows.com', 'apple.com'];

    private const RECIPIENT = 'user-%d';

    public function __construct(
        private NotifierManagerInterface $notifier,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function publicKey(): ?string
    {
        return $this->notifier->getVapidPublicKey();
    }

    public function recipient(User $user): Recipient
    {
        return new Recipient(sprintf(self::RECIPIENT, $user->getId()));
    }

    public function isRegistered(User $user, string $endpoint): bool
    {
        return $this->count($user, $endpoint) > 0;
    }

    public function register(User $user, array $subscription): void
    {
        $endpoint = $subscription['endpoint'] ?? null;

        if ($this->publicKey() === null) {
            throw new BadRequestException('push.unavailable');
        }

        if (!is_string($endpoint) || !$this->isTrusted($endpoint)) {
            throw new BadRequestException('push.invalid');
        }

        if (!$this->isRegistered($user, $endpoint) && $this->count($user) >= self::LIMIT) {
            throw new BadRequestException('push.too_many', ['count' => self::LIMIT]);
        }

        try {
            $this->notifier->subscribe($this->recipient($user), $subscription);
        } catch (NotifierException $exception) {
            throw new BadRequestException('push.invalid', [], $exception);
        }
    }

    public function forget(User $user, string $endpoint): void
    {
        $this->notifier->unsubscribe($endpoint, $this->recipient($user));
    }

    public function forgetAll(User $user): void
    {
        $this->notifier->setup();
        $this->entityManager->getConnection()->delete(NotificationStore::SUBSCRIPTIONS_TABLE, [
            'recipient' => sprintf(self::RECIPIENT, $user->getId()),
        ]);
    }

    private function count(User $user, ?string $endpoint = null): int
    {
        $this->notifier->setup();
        $sql = 'SELECT COUNT(*) FROM `' . NotificationStore::SUBSCRIPTIONS_TABLE . '` WHERE `recipient` = :recipient';
        $parameters = ['recipient' => sprintf(self::RECIPIENT, $user->getId())];

        if ($endpoint !== null) {
            $sql .= ' AND `endpoint_hash` = :hash';
            $parameters['hash'] = hash('sha256', $endpoint);
        }

        return (int) $this->entityManager->getConnection()->fetchOne($sql, $parameters);
    }

    private function isTrusted(string $endpoint): bool
    {
        $parts = parse_url($endpoint);

        if (
            strlen($endpoint) > self::ENDPOINT_MAX_LENGTH
            || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['port'])
            || isset($parts['user'])
        ) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');

        foreach (self::SERVICES as $service) {
            if (str_ends_with($host, '.' . $service)) {
                return true;
            }
        }

        return false;
    }
}
