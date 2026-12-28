<?php

declare(strict_types=1);

namespace App\Event\Team;

use App\Entity\Event;
use App\Entity\EventCollaborator;
use App\Entity\EventInvitation;
use App\Entity\User;
use App\Event\Team\Enum\TeamRole;
use App\Notification\NotificationManager;
use App\Repository\EventCollaboratorRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;

class TeamManager
{
    private const LIMIT = 20;

    public function __construct(
        private EventCollaboratorRepository $collaborators,
        private UserRepository $users,
        private NotificationManager $notifications,
    ) {
    }

    public function overview(Event $event): array
    {
        return $this->collaborators->findByEvent($event);
    }

    public function invite(Event $event, array $data): void
    {
        $email = EventInvitation::normalize((string) $data['email']);
        $members = $this->collaborators->findByEvent($event);

        if ($email === EventInvitation::normalize((string) $event->getOrganizer()?->getEmail())) {
            throw new BadRequestException('team.organizer');
        }

        if (count($members) >= self::LIMIT) {
            throw new BadRequestException('team.too_many', ['count' => self::LIMIT]);
        }

        foreach ($members as $member) {
            if ($member->getEmail() === $email) {
                throw new BadRequestException('team.already_invited');
            }
        }

        $collaborator = (new EventCollaborator())
            ->setEvent($event)
            ->setEmail($email)
            ->setRole(TeamRole::from((string) $data['role']))
            ->setAllDates($event->getSeries() !== null && ($data['allDates'] ?? false));
        $this->collaborators->save($collaborator, true);
        $this->send($collaborator);
    }

    public function resend(Event $event, int $id): void
    {
        $collaborator = $this->find($event, $id);

        if (!$collaborator->isAccepted()) {
            $this->send($collaborator);
        }
    }

    public function changeRole(Event $event, int $id): void
    {
        $collaborator = $this->find($event, $id);
        $this->collaborators->save(
            $collaborator->setRole($collaborator->getRole() === TeamRole::Manager ? TeamRole::Scanner : TeamRole::Manager),
            true,
        );
    }

    public function remove(Event $event, int $id): void
    {
        $this->collaborators->delete($this->find($event, $id), true);
    }

    public function leave(Event $event, User $user): void
    {
        foreach ($this->collaborators->findAccepted($event, $user) as $collaborator) {
            $this->collaborators->delete($collaborator, true);
        }
    }

    public function invitation(string $token, User $user): EventCollaborator
    {
        $collaborator = $this->collaborators->findOneByToken($token);

        if ($collaborator === null || $collaborator->getEvent()?->isDeleted() !== false) {
            throw new NotFoundException('team.not_found');
        }

        if ($collaborator->isAccepted() && $collaborator->getUser()?->getId() !== $user->getId()) {
            throw new BadRequestException('team.already_used');
        }

        if ($collaborator->getEvent()->isOrganizedBy($user)) {
            throw new BadRequestException('team.organizer');
        }

        return $collaborator;
    }

    public function answer(string $token, User $user, bool $accepted): EventCollaborator
    {
        $collaborator = $this->invitation($token, $user);

        if ($collaborator->isAccepted()) {
            return $collaborator;
        }

        if ($accepted) {
            $this->collaborators->save($collaborator->accept($user), true);
        } else {
            $this->collaborators->delete($collaborator, true);
        }

        return $collaborator;
    }

    private function send(EventCollaborator $collaborator): void
    {
        if (!$this->notifications->teamInvitation($collaborator, $this->users->findOneBy(['email' => $collaborator->getEmail()]))) {
            throw new RuntimeException('team.not_sent', ['email' => $collaborator->getEmail()]);
        }
    }

    private function find(Event $event, int $id): EventCollaborator
    {
        foreach ($this->collaborators->findByEvent($event) as $collaborator) {
            if ($collaborator->getId() === $id) {
                return $collaborator;
            }
        }

        throw new NotFoundException('team.not_found');
    }
}
