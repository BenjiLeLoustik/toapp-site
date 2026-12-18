<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\Event;
use App\Entity\User;
use App\Event\Favorite\FavoriteManager;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class FavoriteViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private FavoriteManager $favorites,
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'is_favorite';
    }

    public function __invoke(Event $event): bool
    {
        $user = $this->security->getUser();

        return $user instanceof User && $this->favorites->isFavorite($user, $event);
    }
}
