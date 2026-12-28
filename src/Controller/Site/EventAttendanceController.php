<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\EventReservationParticipant;
use App\Entity\User;
use App\Event\EventManager;
use App\Event\Team\Enum\TeamRole;
use App\Event\Team\EventTeam;
use App\Export\ParticipantExport;
use App\Repository\ServiceRequestRepository;
use App\Reservation\AttendanceManager;
use App\Reservation\ReservationPayments;
use App\Review\TrustScore;
use App\Shared\Exception\AppException;
use App\Shared\Exception\RuntimeException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/my-events/{slug}', name: 'event_attendance_', requirements: ['slug' => self::SLUG_PATTERN])]
#[IsGranted('IS_AUTHENTICATED')]
class EventAttendanceController extends BaseController
{
    private const CSRF_ID = 'event_attendance';

    private const CSRF_HEADER = 'X-CSRF-Token';

    #[Route('', name: 'show', methods: ['GET'])]
    public function show(string $slug): Response
    {
        $event = $this->event($slug);
        $role = $this->get(EventTeam::class)->role($event, $this->getUser());
        $overview = $this->attendance()->overview($event);

        $this->get(TrustScore::class)->preload(array_map(
            static fn (EventReservation $reservation): User => $reservation->getUser(),
            [
                ...$overview['pending'],
                ...array_map(static fn (EventReservationParticipant $participant): EventReservation => $participant->getReservation(), $overview['participants']),
            ],
        ));

        return $this->renderPage('my_event/show.html.twig', [
            'event' => $event,
            'memberRole' => $role,
            'csrfId' => self::CSRF_ID,
            'duplicateCsrfId' => MyEventController::CSRF_ID,
            'tikos' => $this->get(ReservationPayments::class)->summary($event),
            'serviceRequests' => $this->get(ServiceRequestRepository::class)->countOpen($event),
            ...$overview,
        ]);
    }

    #[Route('/reservations/{reference}/{decision}', name: 'decide', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'reference' => '[A-Z0-9]{8}', 'decision' => 'accept|refuse'])]
    public function decide(Request $request, string $slug, string $reference, string $decision): Response
    {
        return $this->perform($request, $slug, 'my_event.manage.pending.' . $decision . '_success', function (Event $event) use ($reference, $decision): void {
            $failed = $this->attendance()->decide($event, $reference, $decision === 'accept');

            if ($failed !== []) {
                $this->addFlash('danger', $this->errorMessage(new RuntimeException('reservation.tickets_not_sent', [
                    'emails' => implode(', ', $failed),
                ])));
            }
        });
    }

    #[Route('/participants/{participant}/{state}', name: 'toggle', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'participant' => '\d+', 'state' => 'in|out'])]
    public function toggle(Request $request, string $slug, int $participant, string $state): Response
    {
        return $this->perform($request, $slug, 'my_event.manage.participants.' . $state . '_success', function (Event $event) use ($participant, $state): void {
            $this->attendance()->toggle($event, $participant, $state === 'in');
        });
    }

    #[Route('/export', name: 'export', methods: ['GET'])]
    public function export(string $slug): Response
    {
        return $this->get(ParticipantExport::class)->response($this->event($slug));
    }

    #[Route('/scan', name: 'scan', methods: ['GET', 'POST'])]
    public function scan(Request $request, string $slug): Response
    {
        $event = $this->event($slug, TeamRole::Scanner);

        if (!$request->isMethod('POST')) {
            return $this->renderPage('my_event/scan.html.twig', [
                'event' => $event,
                'csrfId' => self::CSRF_ID,
                'role' => $this->get(EventTeam::class)->role($event, $this->getUser()),
                'entries' => $this->attendance()->recentEntries($event),
                ...$this->attendance()->progress($event),
            ]);
        }

        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->headers->get(self::CSRF_HEADER, ''))) {
            return $this->json(['valid' => false, 'state' => 'error', 'title' => $this->errorMessage(null), 'message' => ''], 403);
        }

        $payload = $request->toArray();
        $content = $payload['content'] ?? null;
        $source = $payload['source'] ?? null;

        return $this->json($this->attendance()->scan(
            $event,
            is_string($content) ? $content : '',
            is_string($source) ? $source : null
        ));
    }

    private function perform(Request $request, string $slug, string $success, Closure $action): Response
    {
        $event = $this->event($slug);

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute('event_attendance_show', ['slug' => $slug]);
        }

        try {
            $action($event);
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute('event_attendance_show', ['slug' => $slug]);
    }

    private function event(string $slug, TeamRole $role = TeamRole::Manager): Event
    {
        return $this->get(EventManager::class)->find($slug, $this->getUser(), $role);
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function attendance(): AttendanceManager
    {
        return $this->get(AttendanceManager::class);
    }
}
