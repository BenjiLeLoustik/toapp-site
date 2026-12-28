<?php

declare(strict_types=1);

namespace App\Event\Invitation;

use App\Entity\Event;
use App\Entity\EventInvitation;
use App\Entity\User;
use App\Event\Enum\EventAccess;
use App\Event\Team\EventTeam;
use App\Notification\NotificationManager;
use App\Repository\EventInvitationRepository;
use App\Repository\EventReservationRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;

class InvitationManager
{
    public const BATCH_LIMIT = 50;

    private const EVENT_LIMIT = 500;

    private const EMAIL_MAX_LENGTH = 180;

    public function __construct(
        private EventInvitationRepository $invitations,
        private EventReservationRepository $reservations,
        private NotificationManager $notifications,
        private EventTeam $team,
    ) {
    }

    public function overview(Event $event): array
    {
        $booked = [];

        foreach ($this->reservations->findByEvent($event) as $reservation) {
            if ($reservation->getStatus()->holdsPlaces()) {
                $booked[$reservation->getUser()->getId()] = true;
                $booked[EventInvitation::normalize((string) $reservation->getUser()->getEmail())] = true;
            }
        }

        return array_map(static fn (EventInvitation $invitation): array => [
            'invitation' => $invitation,
            'booked' => isset($booked[$invitation->getUser()?->getId() ?? $invitation->getEmail()]),
        ], $this->invitations->findByEvent($event));
    }

    public function isAllowed(Event $event, ?User $user): bool
    {
        return $event->getAccess() !== EventAccess::Invitation
            || $this->team->isMember($event, $user)
            || ($user !== null && $this->invitations->isInvited($event, $user));
    }

    public function assertInvited(Event $event, User $user): void
    {
        if (!$this->isAllowed($event, $user)) {
            throw new BadRequestException('invitation.required');
        }
    }

    public function canSeeAddress(Event $event, ?User $user): bool
    {
        if ($event->isAddressVisible() || $this->team->isMember($event, $user)) {
            return true;
        }

        return $user !== null && $this->reservations->findHeldByUser($event, $user)?->isConfirmed() === true;
    }

    public function invite(Event $event, string $emails): int
    {
        $this->assertOpen($event);
        $addresses = $this->parse($emails);
        $known = [];

        foreach ($this->invitations->findByEvent($event) as $invitation) {
            $known[$invitation->getEmail()] = true;
        }

        $addresses = array_values(array_filter($addresses, static fn (string $email): bool => !isset($known[$email])));

        if ($addresses === []) {
            throw new BadRequestException('invitation.already_invited');
        }

        if (count($known) + count($addresses) > self::EVENT_LIMIT) {
            throw new BadRequestException('invitation.too_many', ['count' => self::EVENT_LIMIT]);
        }

        $failed = [];

        foreach ($addresses as $email) {
            $invitation = (new EventInvitation())->setEvent($event)->setEmail($email);
            $this->invitations->save($invitation, true);

            if (!$this->notifications->invitation($invitation)) {
                $failed[] = $email;
            }
        }

        if ($failed !== []) {
            throw new RuntimeException('invitation.not_sent', ['emails' => implode(', ', $failed)]);
        }

        return count($addresses);
    }

    public function resend(Event $event, int $id): void
    {
        $this->assertOpen($event);
        $invitation = $this->find($event, $id);

        if (!$this->notifications->invitation($invitation)) {
            throw new RuntimeException('invitation.not_sent', ['emails' => $invitation->getEmail()]);
        }
    }

    public function remove(Event $event, int $id): void
    {
        $this->invitations->delete($this->find($event, $id), true);
    }

    public function open(string $token, User $user): Event
    {
        $invitation = $this->invitations->findOneByToken($token)
            ?? throw new NotFoundException('invitation.not_found');
        $event = $invitation->getEvent();

        if (!$event->isVisibleTo($user)) {
            throw new NotFoundException('event.not_found');
        }

        if ($event->isOrganizedBy($user) || $invitation->getUser()?->getId() === $user->getId()) {
            return $event;
        }

        if ($invitation->getUser() !== null) {
            throw new BadRequestException('invitation.already_used');
        }

        $this->invitations->save($invitation->setUser($user), true);

        return $event;
    }

    private function find(Event $event, int $id): EventInvitation
    {
        return $this->invitations->findOneBy(['id' => $id, 'event' => $event])
            ?? throw new NotFoundException('invitation.not_found');
    }

    private function parse(string $emails): array
    {
        $addresses = array_values(array_unique(array_map(
            EventInvitation::normalize(...),
            preg_split('/[\s,;]+/', $emails, -1, PREG_SPLIT_NO_EMPTY) ?: [],
        )));

        if ($addresses === []) {
            throw new BadRequestException('invitation.empty');
        }

        if (count($addresses) > self::BATCH_LIMIT) {
            throw new BadRequestException('invitation.batch', ['count' => self::BATCH_LIMIT]);
        }

        foreach ($addresses as $email) {
            if (strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new BadRequestException('invitation.invalid', ['email' => $email]);
            }
        }

        return $addresses;
    }

    private function assertOpen(Event $event): void
    {
        if (!$event->isPublished() || $event->isPast()) {
            throw new BadRequestException('invitation.closed');
        }
    }
}
