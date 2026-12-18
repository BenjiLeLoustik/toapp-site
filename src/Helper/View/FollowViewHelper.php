<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\User;
use App\Repository\UserFollowRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class FollowViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private UserFollowRepository $follows,
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'is_following';
    }

    public function __invoke(User $organizer): bool
    {
        $user = $this->security->getUser();

        return $user instanceof User
            && $user->getId() !== $organizer->getId()
            && $this->follows->findFollow($user, $organizer) !== null;
    }
}
