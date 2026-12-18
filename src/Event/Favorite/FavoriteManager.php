<?php

declare(strict_types=1);

namespace App\Event\Favorite;

use App\Entity\Event;
use App\Entity\EventFavorite;
use App\Entity\User;
use App\Repository\EventFavoriteRepository;
use App\Shared\Exception\BadRequestException;

class FavoriteManager
{
    private array $ids = [];

    public function __construct(
        private EventFavoriteRepository $favorites,
    ) {
    }

    public function toggle(User $user, Event $event): bool
    {
        $favorite = $this->favorites->findOneFor($user, $event);

        if ($favorite !== null) {
            $this->favorites->delete($favorite, true);
            unset($this->ids[$user->getId()]);

            return false;
        }

        if (!$event->isVisibleTo($user) || $event->isDeleted()) {
            throw new BadRequestException('favorite.unavailable');
        }

        $this->favorites->save(new EventFavorite($user, $event), true);
        unset($this->ids[$user->getId()]);

        return true;
    }

    public function isFavorite(?User $user, Event $event): bool
    {
        return $user !== null && in_array($event->getId(), $this->ids($user), true);
    }

    public function ids(User $user): array
    {
        return $this->ids[$user->getId()] ??= $this->favorites->findEventIds($user);
    }

    public function overview(User $user): array
    {
        $upcoming = [];
        $past = [];

        foreach ($this->favorites->findByUser($user) as $favorite) {
            $event = $favorite->getEvent();

            if (!$event->isVisibleTo($user)) {
                continue;
            }

            if ($event->isPast() || $event->isCancelled()) {
                $past[] = $event;
            } else {
                $upcoming[] = $event;
            }
        }

        return ['upcoming' => $upcoming, 'past' => array_reverse($past)];
    }
}
