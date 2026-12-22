<?php

declare(strict_types=1);

namespace App\Reservation;

use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\EventReservationParticipant;
use App\Event\Enum\EventReservationStatus;
use App\Event\Waitlist\WaitlistManager;
use App\Notification\NotificationManager;
use App\Repository\EventReservationParticipantRepository;
use App\Repository\EventReservationRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use DateTimeInterface;
use NeoPHP\Package\QrCode\QrCodeManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class AttendanceManager
{
    private const SOURCE_MANUAL = 'manual';

    private const RECENT_ENTRIES = 6;

    public function __construct(
        private EventReservationRepository $reservations,
        private EventReservationParticipantRepository $participants,
        private ReservationManager $manager,
        private QrCodeManagerInterface $qrCodes,
        private TranslationManagerInterface $translator,
        private FormatContext $format,
        private NotificationManager $notifications,
        private WaitlistManager $waitlist,
        private ReservationPayments $payments,
    ) {
    }

    public function overview(Event $event): array
    {
        $pending = [];
        $confirmed = [];
        $held = 0;
        $checkedIn = 0;

        foreach ($this->reservations->findByEvent($event) as $reservation) {
            if (!$reservation->getStatus()->holdsPlaces()) {
                continue;
            }

            $participants = iterator_to_array($reservation->getParticipants(), false);
            $held += count($participants);

            if (!$reservation->isConfirmed()) {
                $pending[] = $reservation;

                continue;
            }

            foreach ($participants as $participant) {
                $confirmed[] = $participant;
                $checkedIn += $participant->isCheckedIn() ? 1 : 0;
            }
        }

        return [
            'pending' => $pending,
            'participants' => $confirmed,
            'held' => $held,
            'checkedIn' => $checkedIn,
        ];
    }

    public function decide(Event $event, string $reference, bool $accepted): array
    {
        $this->assertActive($event);

        $reservation = $this->reservations->findOneByReferenceForEvent($reference, $event)
            ?? throw new NotFoundException('reservation.not_found');

        if ($reservation->getStatus() !== EventReservationStatus::Pending) {
            throw new BadRequestException('reservation.already_decided');
        }

        $this->payments->transition($reservation, $accepted ? EventReservationStatus::Confirmed : EventReservationStatus::Refused);

        if ($accepted) {
            return $this->manager->sendTickets($reservation);
        }

        $this->notifications->reservationRefused($reservation);
        $this->waitlist->release($event);

        return [];
    }

    public function toggle(Event $event, int $participantId, bool $present): void
    {
        $this->assertActive($event);

        $participant = $this->participants->find($participantId);

        if ($participant === null || !$this->isExpected($participant->getReservation(), $event)) {
            throw new NotFoundException('reservation.participant_not_found');
        }

        $present ? $this->participants->checkIn($participant) : $this->participants->checkOut($participant);
    }

    public function progress(Event $event): array
    {
        return $this->participants->countAttendance($event);
    }

    public function recentEntries(Event $event): array
    {
        return array_map(fn (EventReservationParticipant $participant): array => [
            'name' => $participant->getFullName(),
            'ticket' => $this->ticketLabel($participant),
            'time' => $this->time($participant->getCheckedInAt(), 'none'),
        ], $this->participants->findLastCheckedIn($event, self::RECENT_ENTRIES));
    }

    public function scan(Event $event, string $content, ?string $source): array
    {
        $participant = $source === self::SOURCE_MANUAL
            ? $this->participantByCode($content)
            : $this->participantByQrCode($content, $source);

        if ($participant === null) {
            return $this->result($event, $source === self::SOURCE_MANUAL ? 'unknown_code' : 'invalid');
        }

        $reservation = $participant->getReservation();

        if ($reservation?->getEvent()?->getId() !== $event->getId()) {
            return $this->result($event, 'wrong_event');
        }

        if ($event->isCancelled() || !$reservation->isConfirmed()) {
            return $this->result($event, 'not_confirmed', $participant);
        }

        if (!$this->participants->checkIn($participant)) {
            return $this->result($event, 'already', $participant, $this->participants->checkedInAt($participant));
        }

        return $this->result($event, 'valid', $participant, $this->participants->checkedInAt($participant));
    }

    private function participantByQrCode(string $content, ?string $source): ?EventReservationParticipant
    {
        $result = $this->qrCodes->read($content, $source);
        $data = $result->getData();
        $token = is_array($data) && is_string($data['ticket'] ?? null) ? $data['ticket'] : null;

        if (!$result->isValid() || !$result->isSigned() || $token === null) {
            return null;
        }

        return $this->participants->findOneBy(['token' => $token]);
    }

    private function participantByCode(string $code): ?EventReservationParticipant
    {
        if (preg_match('/^([A-Z0-9]{8})\s*-?\s*(\d+)$/', strtoupper(trim($code)), $matches) !== 1) {
            return null;
        }

        $participant = $this->participants->find((int) $matches[2]);

        return $participant?->getReservation()?->getReference() === $matches[1] ? $participant : null;
    }

    private function result(Event $event, string $state, ?EventReservationParticipant $participant = null, ?DateTimeInterface $checkedInAt = null): array
    {
        $parameters = [
            'name' => $participant?->getFullName() ?? '',
            'ticket' => $participant === null ? '' : $this->ticketLabel($participant),
            'time' => $checkedInAt === null ? '' : $this->time($checkedInAt),
        ];

        return [
            'valid' => $state === 'valid',
            'state' => $state,
            'title' => $this->translator->translate('my_event.scan.result.' . $state . '.title'),
            'message' => $this->translator->translate('my_event.scan.result.' . $state . '.message', $parameters),
            'name' => $parameters['name'],
            'ticket' => $parameters['ticket'],
            'time' => $checkedInAt === null ? '' : $this->time($checkedInAt, 'none'),
            ...$this->progress($event),
        ];
    }

    private function ticketLabel(EventReservationParticipant $participant): string
    {
        $reservation = $participant->getReservation();

        if ($reservation->getTotal() === 0) {
            return $participant->getTicketName();
        }

        return $participant->getTicketName() . ' · ' . $this->translator->translate('my_event.manage.payment.' . ($reservation->isPaidInTikos() ? 'tiko' : 'on_site'));
    }

    private function time(DateTimeInterface $date, string $dateStyle = 'short'): string
    {
        return $this->format->format($date, $dateStyle, 'short');
    }

    private function isExpected(?EventReservation $reservation, Event $event): bool
    {
        return $reservation !== null
            && $reservation->isConfirmed()
            && $reservation->getEvent()?->getId() === $event->getId();
    }

    private function assertActive(Event $event): void
    {
        if ($event->isCancelled()) {
            throw new BadRequestException('event.cancelled');
        }
    }
}
