<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Notification\NotificationManager;
use App\Repository\UserRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Api\RateLimiter\RateLimiterFactory;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Security\SecurityManagerInterface;
use NeoPHP\Package\Security\Signature\UserTokenSigner;

class PasswordResetManager
{
    private const LIFETIME = 3600;

    private const FIREWALL = 'main';

    public function __construct(
        private UserRepository $users,
        private UserTokenSigner $signer,
        private UserPasswordHasher $hasher,
        private SecurityManagerInterface $security,
        private RateLimiterFactory $limiters,
        private RoutingManagerInterface $routing,
        private NotificationManager $notifications,
    ) {
    }

    public function request(string $email, ?string $ip): void
    {
        $email = mb_strtolower(trim($email));

        if (!$this->limiters->create('password_reset_ip', (string) $ip)->consume(1)->isAccepted()) {
            throw new BadRequestException('password_reset.too_many');
        }

        if (!$this->limiters->create('password_reset', $email)->consume(1)->isAccepted()) {
            return;
        }

        $user = $this->users->findOneBy(['email' => $email]);

        if ($user !== null && !$user->isBlocked()) {
            $this->notify($user);
        }
    }

    public function send(User $user): void
    {
        if ($user->isBlocked()) {
            throw new BadRequestException('password_reset.blocked');
        }

        if (!$this->notify($user)) {
            throw new RuntimeException('password_reset.not_sent');
        }
    }

    public function user(string $token): User
    {
        $email = $this->signer->getIdentifier($token);
        $user = $email === null ? null : $this->users->findOneBy(['email' => $email]);

        if ($user === null || $user->isBlocked() || !$this->signer->isValid($user, $token, UserTokenSigner::PURPOSE_RESET_PASSWORD)) {
            throw new BadRequestException('password_reset.invalid');
        }

        return $user;
    }

    public function reset(string $token, string $password): void
    {
        $user = $this->user($token);
        $this->users->save($user->setPassword($this->hasher->hashPassword($user, $password)), true);
        $this->security->revokeAllRememberMeTokens($user, self::FIREWALL);
    }

    private function notify(User $user): bool
    {
        $token = $this->signer->create($user, UserTokenSigner::PURPOSE_RESET_PASSWORD, self::LIFETIME);

        return $this->notifications->passwordReset(
            $user,
            $this->routing->generate('security_password_reset', ['token' => $token], true),
            intdiv(self::LIFETIME, 60),
        );
    }
}
