<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use NeoPHP\Package\Security\Contract\UserCheckerInterface;
use NeoPHP\Package\Security\Contract\UserInterface;
use NeoPHP\Package\Security\Exception\CustomUserMessageAuthenticationException;

class BlockedUserChecker implements UserCheckerInterface
{
    private const MESSAGE = 'Your account is blocked.';

    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user): void
    {
        if ($user instanceof User && $user->isBlocked()) {
            throw new CustomUserMessageAuthenticationException(self::MESSAGE);
        }
    }
}
