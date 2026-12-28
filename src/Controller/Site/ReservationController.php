<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Event;
use App\Event\EventAvailability;
use App\Event\Invitation\InvitationManager;
use App\Event\Promo\PromoCodeManager;
use App\Form\Reservation\OrganizerMessageForm;
use App\Form\Reservation\ParticipantForm;
use App\Form\Reservation\ReservationForm;
use App\Repository\EventRepository;
use App\Reservation\OrganizerMessenger;
use App\Reservation\ReservationManager;
use App\Review\ReviewManager;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use App\Shared\Translation\ExceptionTranslator;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\TikoConverter;
use App\Wallet\WalletManager;
use Closure;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/', name: 'reservation_')]
#[IsGranted('IS_AUTHENTICATED')]
class ReservationController extends BaseController
{
    private const REFERENCE_PATTERN = '[A-Z0-9]{8}';

    private const SEND_CSRF_ID = 'reservation_send';

    private const MANAGE_CSRF_ID = 'reservation_manage';

    #[Route('/my-tickets', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('reservation/index.html.twig', [
            'rows' => $this->reservations()->overview($this->getUser()),
            'reviewable' => $this->get(ReviewManager::class)->pending($this->getUser()),
            'csrfId' => self::MANAGE_CSRF_ID,
        ]);
    }

    #[Route('/events/{slug}/reservation', name: 'create', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function create(Request $request, string $slug): Response
    {
        $event = $this->event($slug);
        $availability = $this->get(EventAvailability::class);

        $invited = $this->get(InvitationManager::class)->isAllowed($event, $this->getUser());

        if (!$invited || !$availability->isBookable($event)) {
            $this->addFlash('danger', $this->errorMessage(new BadRequestException($invited ? 'reservation.unavailable' : 'invitation.required')));

            return $this->redirectToRoute('event_show', ['slug' => $slug]);
        }

        $user = $this->getUser();
        $reservations = $this->reservations();
        $limit = $availability->participantLimit($event);
        $tikos = $this->get(TikoConverter::class)->accepts($event);

        $form = $this->createForm(ReservationForm::class, $reservations->initialData($event, $request->query->all(), $user), [
            'event' => $event,
            'limit' => $limit,
            'tikos' => $tikos,
            'promo' => $this->get(PromoCodeManager::class)->isOffered($event),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                return $this->redirectToRoute('reservation_show', [
                    'reference' => $reservations->create($event, $form->getData(), $user)->getReference(),
                ]);
            } catch (AppException $exception) {
                $form->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('reservation/create.html.twig', [
            'event' => $event,
            'form' => $form,
            'remaining' => $availability->remaining($event),
            'participantLimit' => $limit,
            'tikos' => $tikos,
            'shopOpen' => $tikos && $this->get(ShopSettingsManager::class)->isOpen(),
            'balance' => $tikos ? $this->get(WalletManager::class)->balance($user) : 0,
        ]);
    }

    #[Route('/reservations/{reference}', name: 'show', methods: ['GET'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function show(string $reference): Response
    {
        $reservations = $this->reservations();
        $reservation = $reservations->find($reference, $this->getUser());

        return $this->renderPage('reservation/show.html.twig', [
            'event' => $reservation->getEvent(),
            'reservation' => $reservation,
            'state' => $reservations->state($reservation),
            'active' => $reservations->isActive($reservation),
            'reviewable' => $this->get(ReviewManager::class)->canReview($reservation->getEvent(), $this->getUser()),
            'cancellable' => $reservations->isCancellable($reservation),
            'reducible' => $reservations->isReducible($reservation),
            'qrCodes' => $reservations->qrCodes($reservation),
            'sendCsrfId' => self::SEND_CSRF_ID,
            'manageCsrfId' => self::MANAGE_CSRF_ID,
            'addressVisible' => $this->get(InvitationManager::class)->canSeeAddress($reservation->getEvent(), $this->getUser()),
            'messageForm' => $this->get(OrganizerMessenger::class)->isReachable($reservation) ? $this->createForm(OrganizerMessageForm::class) : null,
        ]);
    }

    #[Route('/reservations/{reference}/message', name: 'message', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function message(Request $request, string $reference): Response
    {
        $reservation = $this->reservations()->find($reference, $this->getUser());
        $form = $this->createForm(OrganizerMessageForm::class);
        $form->handleRequest($request);

        try {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('reservation.message_invalid');
            }

            $this->get(OrganizerMessenger::class)->send($reservation, (string) $form->getData()['content']);
            $this->addFlash('success', 'reservation.contact.sent');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute('reservation_show', ['reference' => $reference]);
    }

    #[Route('/reservations/{reference}/cancel', name: 'cancel', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN])]
    public function cancel(Request $request, string $reference): Response
    {
        return $this->perform($request, 'reservation.cancel.success', function () use ($reference): void {
            $this->reservations()->cancel($this->reservations()->find($reference, $this->getUser()));
        }, $this->redirectToRoute('reservation_index'));
    }

    #[Route('/reservations/{reference}/participants/{participant}/edit', name: 'participant_edit', methods: ['GET', 'POST'], requirements: ['reference' => self::REFERENCE_PATTERN, 'participant' => '\d+'])]
    public function editParticipant(Request $request, string $reference, int $participant): Response
    {
        $reservations = $this->reservations();
        $reservation = $reservations->find($reference, $this->getUser());
        $redirect = $this->redirectToRoute('reservation_show', ['reference' => $reference]);

        try {
            $guest = $reservations->editableParticipant($reservation, $participant);
        } catch (BadRequestException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));

            return $redirect;
        }

        $form = $this->createForm(ParticipantForm::class, [
            'firstName' => $guest->getFirstName(),
            'lastName' => $guest->getLastName(),
            'email' => $guest->getEmail(),
            'birthDate' => $guest->getBirthDate(),
        ], [
            'identity_only' => true,
            'minimum_age' => $reservation->getEvent()->getMinimumAge(),
            'csrf_token_id' => 'reservation_participant',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $transferred = $reservations->updateParticipant($reservation, $guest, $form->getData());

            if (!$transferred || !$reservation->isConfirmed()) {
                $this->addFlash('success', 'reservation.participant.updated');
            } elseif ($reservations->deliver($reservation, $guest)) {
                $this->addFlash('success', 'reservation.participant.transferred|' . $guest->getEmail());
            } else {
                $this->addFlash('danger', $this->errorMessage(new RuntimeException('reservation.ticket_not_sent', [
                    'email' => $guest->getEmail(),
                ])));
            }

            return $redirect;
        }

        return $this->renderPage('reservation/participant.html.twig', [
            'reservation' => $reservation,
            'participant' => $guest,
            'form' => $form,
        ]);
    }

    #[Route('/reservations/{reference}/participants/{participant}/remove', name: 'participant_remove', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN, 'participant' => '\d+'])]
    public function removeParticipant(Request $request, string $reference, int $participant): Response
    {
        return $this->perform($request, 'reservation.participant.removed', function () use ($reference, $participant): void {
            $this->reservations()->removeParticipant($this->reservations()->find($reference, $this->getUser()), $participant);
        }, $this->redirectToRoute('reservation_show', ['reference' => $reference]));
    }

    #[Route('/reservations/{reference}/participants/{participant}/send', name: 'send', methods: ['POST'], requirements: ['reference' => self::REFERENCE_PATTERN, 'participant' => '\d+'])]
    public function send(Request $request, string $reference, int $participant): Response
    {
        $redirect = $this->redirectToRoute('reservation_show', ['reference' => $reference]);

        if (!$this->isCsrfTokenValid(self::SEND_CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $redirect;
        }

        try {
            $reservations = $this->reservations();
            $recipient = $reservations->sendTicket($reservations->find($reference, $this->getUser()), $participant);

            $this->addFlash('success', 'reservation.show.sent|' . $recipient->getEmail());
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $redirect;
    }

    private function perform(Request $request, string $success, Closure $action, Response $redirect): Response
    {
        if (!$this->isCsrfTokenValid(self::MANAGE_CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $redirect;
        }

        try {
            $action();
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $redirect;
    }

    private function event(string $slug): Event
    {
        $event = $this->get(EventRepository::class)->findOneBySlug($slug);

        if ($event === null || !$event->isVisibleTo($this->getUser())) {
            throw new NotFoundException('event.not_found');
        }

        return $event;
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function reservations(): ReservationManager
    {
        return $this->get(ReservationManager::class);
    }
}