<?php

declare(strict_types=1);

namespace App\Profile;

use App\Entity\Event;
use App\Entity\User;
use App\Entity\UserFollow;
use App\Notification\NotificationManager;
use App\Repository\EventRepository;
use App\Repository\UserFollowRepository;
use App\Shared\Exception\BadRequestException;

class FollowManager
{
    public function __construct(
        private UserFollowRepository $follows,
        private EventRepository $events,
        private NotificationManager $notifications,
    ) {
    }

    public function isFollowing(?User $follower, User $organizer): bool
    {
        return $follower !== null
            && $follower->getId() !== $organizer->getId()
            && $this->follows->findFollow($follower, $organizer) !== null;
    }

    public function countFollowers(User $organizer): int
    {
        return $this->follows->countFollowers($organizer);
    }

    public function toggle(User $follower, User $organizer): bool
    {
        if ($follower->getId() === $organizer->getId()) {
            throw new BadRequestException('follow.self');
        }

        $follow = $this->follows->findFollow($follower, $organizer);

        if ($follow !== null) {
            $this->follows->delete($follow, true);

            return false;
        }

        $this->follows->save(new UserFollow($follower, $organizer), true);

        return true;
    }

    public function followed(User $follower): array
    {
        $organizers = array_map(static fn (UserFollow $follow): User => $follow->getOrganizer(), $this->follows->findFollowedBy($follower));
        $counts = $this->events->countUpcomingByOrganizers(array_map(static fn (User $user): int => (int) $user->getId(), $organizers));

        return array_map(static fn (User $organizer): array => [
            'user' => $organizer,
            'upcoming' => $counts[$organizer->getId()] ?? 0,
        ], $organizers);
    }

    public function announce(Event $event): int
    {
        $organizer = $event->getOrganizer();

        if ($organizer === null || !$event->isListed() || $event->isPast()) {
            return 0;
        }

        $sent = 0;

        foreach ($this->follows->findFollowers($organizer) as $follower) {
            $this->notifications->followedEventPublished($event, $follower);
            $sent++;
        }

        return $sent;
    }
}
