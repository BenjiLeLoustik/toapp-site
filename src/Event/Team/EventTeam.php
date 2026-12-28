<?php

declare(strict_types=1);

namespace App\Event\Team;

use App\Entity\Event;
use App\Entity\EventCollaborator;
use App\Entity\User;
use App\Event\Team\Enum\TeamRole;
use App\Repository\EventCollaboratorRepository;
use App\Repository\EventRepository;

class EventTeam
{
    public function __construct(
        private EventCollaboratorRepository $collaborators,
        private EventRepository $events,
    ) {
    }

    public function role(Event $event, ?User $user): ?TeamRole
    {
        if ($user === null) {
            return null;
        }

        if ($event->isOrganizedBy($user)) {
            return TeamRole::Owner;
        }

        return $this->highest(array_map(
            static fn (EventCollaborator $collaborator): TeamRole => $collaborator->getRole(),
            $this->collaborators->findAccepted($event, $user),
        ));
    }

    public function isMember(Event $event, ?User $user): bool
    {
        return $this->role($event, $user) !== null;
    }

    public function managers(Event $event): array
    {
        $managers = [];

        foreach ($this->collaborators->findAccepted($event) as $collaborator) {
            $user = $collaborator->getUser();

            if ($user !== null && !$user->isBlocked() && !$user->isDeleted() && $collaborator->getRole()->canManage()) {
                $managers[$user->getId()] = $user;
            }
        }

        return array_values($managers);
    }

    public function shared(User $user): array
    {
        $rows = [];

        foreach ($this->collaborators->findByUser($user) as $collaborator) {
            $event = $collaborator->getEvent();
            $events = $collaborator->isForAllDates() && $event->getSeries() !== null
                ? $this->events->findBySeries($event->getSeries())
                : [$event];

            foreach ($events as $date) {
                if ($date->isDeleted() || $date->isOrganizedBy($user)) {
                    continue;
                }

                $role = $rows[$date->getId()]['role'] ?? $collaborator->getRole();
                $rows[$date->getId()] = [
                    'event' => $date,
                    'role' => $this->highest([$role, $collaborator->getRole()]),
                ];
            }
        }

        return $rows;
    }

    private function highest(array $roles): ?TeamRole
    {
        $highest = null;

        foreach ($roles as $role) {
            if ($highest === null || $role->covers($highest)) {
                $highest = $role;
            }
        }

        return $highest;
    }
}
