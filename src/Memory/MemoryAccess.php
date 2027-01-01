<?php

declare(strict_types=1);

namespace App\Memory;

use App\Entity\Event;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Repository\MemoryPostRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\AccessDeniedException;
use App\Shared\Exception\NotFoundException;

class MemoryAccess
{
    private array $memberIds = [];

    private array $members = [];

    public function __construct(
        private MemoryPostRepository $posts,
        private UserRepository $users,
        private EventRepository $events,
    ) {
    }

    public function event(string $slug, ?User $user): Event
    {
        $event = $this->events->findOneBySlug($slug);

        if ($event === null || !$event->areMemoriesOpen()) {
            throw new NotFoundException('memory.not_found');
        }

        if (!$this->isMember($event, $user)) {
            throw new AccessDeniedException('memory.forbidden');
        }

        return $event;
    }

    public function canOpen(Event $event, ?User $user): bool
    {
        return $event->areMemoriesOpen() && $this->isMember($event, $user);
    }

    public function isMember(Event $event, ?User $user): bool
    {
        if ($user === null || $user->getId() === null || $user->isBlocked()) {
            return false;
        }

        return in_array($user->getId(), $this->memberIds($event), true);
    }

    public function memberIds(Event $event): array
    {
        return $this->memberIds[$event->getId()] ??= array_values(array_unique(array_filter([
            $event->getOrganizer()?->getId(),
            ...$this->posts->findMemberIds($event),
        ])));
    }

    public function members(Event $event): array
    {
        if (isset($this->members[$event->getId()])) {
            return $this->members[$event->getId()];
        }

        $ids = $this->memberIds($event);
        $members = $ids === [] ? [] : array_values(array_filter(
            $this->users->findBy(['id' => $ids]),
            static fn (User $user): bool => !$user->isDeleted() && !$user->isBlocked() && $user->getFullName() !== '',
        ));

        $organizerId = $event->getOrganizer()?->getId();

        usort($members, static fn (User $a, User $b): int => [$b->getId() === $organizerId, strtolower($a->getFullName())] <=> [$a->getId() === $organizerId, strtolower($b->getFullName())]);

        return $this->members[$event->getId()] = $members;
    }

    public function events(User $user): array
    {
        $ids = $this->posts->findEventIdsFor($user);

        if ($ids === []) {
            return [];
        }

        $events = [];

        foreach ($this->events->findBy(['id' => $ids]) as $event) {
            $events[$event->getId()] = $event;
        }

        return array_values(array_filter(array_map(static fn (int $id): ?Event => $events[$id] ?? null, $ids)));
    }
}
