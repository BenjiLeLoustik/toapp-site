<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Exception\BadRequestException;
use App\Website\WebsiteContext;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Security\TwoFactor\Totp;
use NeoPHP\Package\Security\TwoFactor\TwoFactorManager;

class TwoFactorEnrollment
{
    private const SESSION_KEY = '_two_factor_secret';

    public function __construct(
        private UserRepository $users,
        private UserPasswordHasher $hasher,
        private SessionManagerInterface $session,
        private Totp $totp,
        private TwoFactorManager $manager,
        private WebsiteContext $website,
    ) {
    }

    public function secret(): string
    {
        $secret = $this->session->get(self::SESSION_KEY);

        if (!is_string($secret)) {
            $secret = $this->totp->generateSecret();
            $this->session->set(self::SESSION_KEY, $secret);
        }

        return $secret;
    }

    public function uri(User $user): string
    {
        return $this->totp->getUri($this->secret(), (string) $user->getEmail(), $this->website->name());
    }

    public function enable(User $user, string $code): array
    {
        $secret = $this->secret();

        if ($this->totp->verify($secret, $this->clean($code)) === null) {
            throw new BadRequestException('two_factor.code_invalid');
        }

        $codes = $this->totp->generateBackupCodes();
        $this->users->save($user->setTwoFactor($secret, array_map($this->totp->hashBackupCode(...), $codes)), true);
        $this->session->remove(self::SESSION_KEY);

        return $codes;
    }

    public function disable(User $user, string $password): void
    {
        if (!$this->hasher->isPasswordValid($user, $password)) {
            throw new BadRequestException('settings.wrong_password');
        }

        $this->users->save($user->setTwoFactor(null), true);
    }

    public function verify(User $user, string $code): bool
    {
        $digits = $this->clean($code);

        if (ctype_digit($digits) && strlen($digits) === Totp::DIGITS) {
            return $this->manager->verify($user, $digits);
        }

        $hash = $this->manager->verifyBackupCode($user, trim($code));

        if ($hash === null) {
            return false;
        }

        $this->users->save($user->setTwoFactor(
            $user->getTotpSecret(),
            array_diff($user->getBackupCodeHashes(), [$hash]),
        ), true);

        return true;
    }

    private function clean(string $code): string
    {
        return (string) preg_replace('/\s+/', '', $code);
    }
}
