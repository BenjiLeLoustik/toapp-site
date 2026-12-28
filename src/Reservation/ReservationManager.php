<?php

declare(strict_types=1);

namespace App\Reservation;

use App\Entity\Event;
use App\Entity\EventOption;
use App\Entity\EventReservation;
use App\Entity\EventReservationOption;
use App\Entity\EventReservationParticipant;
use App\Entity\User;
use App\Event\Enum\EventPayment;
use App\Event\Enum\EventReservationStatus;
use App\Event\EventAvailability;
use App\Event\Invitation\InvitationManager;
use App\Event\Promo\PromoCodeManager;
use App\Event\Waitlist\WaitlistManager;
use App\Form\Event\EventOptionForm;
use App\Form\Reservation\ReservationExtrasForm;
use App\Mailer\AppMailer;
use App\Notification\NotificationManager;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Mailer\Exception\MailerException;
use NeoPHP\Component\Mailer\Mime\Email;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;
use NeoPHP\Package\QrCode\Model\QrCode;
use NeoPHP\Package\QrCode\QrCodeManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ReservationManager
{
    private const STATE_PAST = 'past';

    private const STATE_EVENT_CANCELLED = 'event_cancelled';

    private const REFERENCE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const QR_CODE_SIZE = 320;

    private const QR_CODE_EMBED_NAME = 'ticket.png';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private EventAvailability $availability,
        private QrCodeManagerInterface $qrCodes,
        private AppMailer $mailer,
        private ViewManagerInterface $view,
        private TranslationManagerInterface $translator,
        private NotificationManager $notifications,
        private FormatContext $format,
        private InvitationManager $invitations,
        private WaitlistManager $waitlist,
        private ReservationPayments $payments,
        private PromoCodeManager $promoCodes,
    ) {
    }

    public function initialData(Event $event, array $query, User $user): array
    {
        $limit = $this->availability->participantLimit($event);
        $requestedTickets = is_array($query['tickets'] ?? null) ? $query['tickets'] : [];
        $requestedExtras = is_array($query['extras'] ?? null) ? $query['extras'] : [];
        $tickets = array_values(iterator_to_array($event->getTickets()));
        $participants = [];

        foreach ($tickets as $ticket) {
            $quantity = max(0, (int) ($requestedTickets[$ticket->getId()] ?? 0));

            for ($i = 0; $i < $quantity && count($participants) < $limit; $i++) {
                $participants[] = ['ticket' => $ticket, 'extras' => []];
            }
        }

        if ($participants === []) {
            $participants[] = ['ticket' => $tickets[0] ?? null, 'extras' => []];
        }

        $participants[0] += [
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'email' => $user->getEmail(),
        ];

        foreach ($event->getParticipantOptions() as $option) {
            $quantity = min(count($participants), max(0, (int) ($requestedExtras[$option->getId()] ?? 0)));

            for ($i = 0; $i < $quantity; $i++) {
                $participants[$i]['extras'][] = $option;
            }
        }

        $extras = [];

        foreach ($event->getSharedOptions() as $option) {
            $extras[ReservationExtrasForm::fieldName($option)] = min(
                $option->getMaxQuantity() ?? EventOptionForm::QUANTITY_MAX,
                max(0, (int) ($requestedExtras[$option->getId()] ?? 0))
            );
        }

        return [
            'participants' => $participants,
            'extras' => $extras,
            'message' => null,
            'payment' => EventPayment::OnSite->value,
        ];
    }

    public function create(Event $event, array $data, User $user): EventReservation
    {
        $this->invitations->assertInvited($event, $user);
        $reservation = $this->build($event, $data, $user);
        $this->promoCodes->apply($reservation, $data['promoCode'] ?? null);
        $this->payments->prepare($reservation, $data);

        $this->entityManager->transactional(function () use ($event, $reservation): void {
            $this->events->lock($event);

            if (!$this->availability->isBookable($event) || count($reservation->getParticipants()) > $this->availability->participantLimit($event)) {
                throw new BadRequestException('reservation.full');
            }

            $this->promoCodes->reserve($reservation);
            $this->payments->charge($reservation);
            $this->entityManager->persist($reservation);
        });

        $this->waitlist->booked($event, $user);
        $this->notifications->reservationReceived($reservation);

        return $reservation;
    }

    public function find(string $reference, User $user): EventReservation
    {
        return $this->reservations->findOneByReferenceForUser($reference, $user)
            ?? throw new NotFoundException('reservation.not_found');
    }

    public function overview(User $user): array
    {
        return array_map(fn (EventReservation $reservation): array => [
            'reservation' => $reservation,
            'state' => $this->state($reservation),
            'cancellable' => $this->isCancellable($reservation),
        ], $this->reservations->findByUser($user));
    }

    public function state(EventReservation $reservation): string
    {
        $event = $reservation->getEvent();

        return match (true) {
            !$reservation->getStatus()->holdsPlaces() => $reservation->getStatus()->value,
            $event->isCancelled() => self::STATE_EVENT_CANCELLED,
            $event->isPast() => self::STATE_PAST,
            default => $reservation->getStatus()->value,
        };
    }

    public function isActive(EventReservation $reservation): bool
    {
        return $this->state($reservation) === $reservation->getStatus()->value
            && $reservation->getStatus()->holdsPlaces();
    }

    public function isCancellable(EventReservation $reservation): bool
    {
        return $this->isActive($reservation) && !$reservation->hasCheckedInParticipant() && $this->payments->isRefundable($reservation);
    }

    public function isReducible(EventReservation $reservation): bool
    {
        return $this->isActive($reservation) && count($reservation->getParticipants()) > 1 && $this->payments->isRefundable($reservation);
    }

    public function cancel(EventReservation $reservation): void
    {
        if (!$this->isCancellable($reservation)) {
            throw new BadRequestException('reservation.not_editable');
        }

        $this->payments->transition($reservation, EventReservationStatus::Cancelled);
        $this->notifications->reservationCancelled($reservation);
        $this->waitlist->release($reservation->getEvent());
    }

    public function cancelByTeam(EventReservation $reservation): void
    {
        if (!$this->isActive($reservation)) {
            throw new BadRequestException('reservation.not_editable');
        }

        $this->payments->transition($reservation, EventReservationStatus::Cancelled);
        $this->notifications->reservationCancelled($reservation);
        $this->waitlist->release($reservation->getEvent());

        if (!$this->notifications->reservationCancelledByTeam($reservation)) {
            throw new RuntimeException('reservation.cancellation_not_sent');
        }
    }

    public function editableParticipant(EventReservation $reservation, int $participantId): EventReservationParticipant
    {
        $participant = $this->participant($reservation, $participantId);

        if (!$this->isActive($reservation) || $participant->isCheckedIn()) {
            throw new BadRequestException('reservation.not_editable');
        }

        return $participant;
    }

    public function updateParticipant(EventReservation $reservation, EventReservationParticipant $participant, array $data): bool
    {
        $previousEmail = $participant->getEmail();

        $participant
            ->setFirstName($data['firstName'])
            ->setLastName($data['lastName'])
            ->setEmail($data['email']);

        if (array_key_exists('birthDate', $data)) {
            $participant->setBirthDate($data['birthDate']);
        }

        $transferred = $participant->getEmail() !== $previousEmail;

        if ($transferred) {
            $participant->renewToken();
        }

        $this->reservations->save($reservation, true);

        return $transferred;
    }

    public function removeParticipant(EventReservation $reservation, int $participantId): void
    {
        $participant = $this->editableParticipant($reservation, $participantId);

        if (count($reservation->getParticipants()) < 2) {
            throw new BadRequestException('reservation.last_participant');
        }

        if (!$this->isReducible($reservation)) {
            throw new BadRequestException('reservation.not_editable');
        }

        $this->payments->reduce($reservation, $participantId, static function () use ($reservation, $participant): void {
            foreach (iterator_to_array($reservation->getOptions()) as $option) {
                if ($option->getParticipant()?->getId() === $participant->getId()) {
                    $reservation->removeOption($option);
                }
            }

            $reservation->removeParticipant($participant)->computeTotal();
        });

        $this->notifications->participantRemoved($reservation, $participant->getFullName());
        $this->waitlist->release($reservation->getEvent());
    }

    public function qrCodes(EventReservation $reservation): array
    {
        if (!$reservation->isConfirmed()) {
            return [];
        }

        $qrCodes = [];

        foreach ($reservation->getParticipants() as $participant) {
            $qrCodes[$participant->getId()] = $this->qrCode($participant)->toSvg();
        }

        return $qrCodes;
    }

    public function sendTicket(EventReservation $reservation, int $participantId): EventReservationParticipant
    {
        if (!$reservation->isConfirmed()) {
            throw new BadRequestException('reservation.pending');
        }

        $participant = $this->participant($reservation, $participantId);
        $event = $reservation->getEvent();
        $user = $reservation->getUser();
        $recipient = strcasecmp((string) $user?->getEmail(), $participant->getEmail()) === 0 ? $user : null;

        $email = (new Email())
            ->to($participant->getEmail())
            ->subject($this->translator->translate('email.reservation.subject', ['event' => $event->getTitle()]))
            ->embed($this->qrCode($participant)->toPng(), self::QR_CODE_EMBED_NAME, 'image/png')
            ->html($this->format->forRecipient($recipient, fn (): string => $this->view->render('emails/reservation/ticket.html.twig', [
                'event' => $event,
                'reservation' => $reservation,
                'participant' => $participant,
                'qrCode' => 'cid:' . self::QR_CODE_EMBED_NAME,
            ])))
            ->text($this->translator->translate('email.reservation.preheader', [
                'event' => $event->getTitle(),
                'reference' => $reservation->getReference(),
            ]));

        $this->mailer->send($email);

        return $participant;
    }

    public function deliver(EventReservation $reservation, EventReservationParticipant $participant): bool
    {
        try {
            $this->sendTicket($reservation, $participant->getId());
        } catch (MailerException) {
            return false;
        }

        return true;
    }

    public function sendTickets(EventReservation $reservation): array
    {
        $failed = [];

        foreach ($reservation->getParticipants() as $participant) {
            if (!$this->deliver($reservation, $participant)) {
                $failed[] = $participant->getEmail();
            }
        }

        return $failed;
    }

    private function build(Event $event, array $data, User $user): EventReservation
    {
        $reservation = (new EventReservation())
            ->setEvent($event)
            ->setUser($user)
            ->setReference($this->generateReference())
            ->setMessage($data['message'] ?? null)
            ->setStatus($event->getAccess()->confirmsReservations() ? EventReservationStatus::Confirmed : EventReservationStatus::Pending);

        foreach ($data['participants'] as $row) {
            $participant = (new EventReservationParticipant())
                ->setTicket($row['ticket'])
                ->setFirstName($row['firstName'])
                ->setLastName($row['lastName'])
                ->setEmail($row['email'])
                ->setBirthDate($row['birthDate'] ?? null);

            $reservation->addParticipant($participant);

            foreach ($row['extras'] ?? [] as $option) {
                $reservation->addOption($this->line($option, 1)->setParticipant($participant));
            }
        }

        foreach ($event->getSharedOptions() as $option) {
            $quantity = (int) ($data['extras'][ReservationExtrasForm::fieldName($option)] ?? 0);

            if ($quantity > 0) {
                $reservation->addOption($this->line($option, $quantity));
            }
        }

        return $reservation->computeTotal();
    }

    private function line(EventOption $option, int $quantity): EventReservationOption
    {
        return (new EventReservationOption())
            ->setOption($option)
            ->setQuantity($quantity);
    }

    private function participant(EventReservation $reservation, int $id): EventReservationParticipant
    {
        foreach ($reservation->getParticipants() as $participant) {
            if ($participant->getId() === $id) {
                return $participant;
            }
        }

        throw new NotFoundException('reservation.participant_not_found');
    }

    private function qrCode(EventReservationParticipant $participant): QrCode
    {
        return $this->qrCodes->signed([
            'ticket' => $participant->getToken(),
        ], options: ['size' => self::QR_CODE_SIZE]);
    }

    private function generateReference(): string
    {
        $max = strlen(self::REFERENCE_ALPHABET) - 1;

        do {
            $reference = '';

            for ($i = 0; $i < EventReservation::REFERENCE_LENGTH; $i++) {
                $reference .= self::REFERENCE_ALPHABET[random_int(0, $max)];
            }
        } while ($this->reservations->referenceExists($reference));

        return $reference;
    }
}