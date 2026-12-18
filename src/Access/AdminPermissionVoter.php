<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Enum\AdminPermission;
use App\Entity\User;
use NeoPHP\Package\Security\Attribute\AsVoter;
use NeoPHP\Package\Security\Contract\AbstractVoter;
use NeoPHP\Package\Security\Contract\TokenInterface;

#[AsVoter]
class AdminPermissionVoter extends AbstractVoter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return AdminPermission::tryFrom($attribute) !== null;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $user->getAdminRole()?->grants(AdminPermission::from($attribute)) === true;
    }
}
