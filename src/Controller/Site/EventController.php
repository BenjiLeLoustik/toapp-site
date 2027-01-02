<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Audience\AudienceRecorder;
use App\Audience\Enum\AudienceSubject;
use App\Controller\BaseController;
use App\Event\EventAvailability;
use App\Event\EventDraftManager;
use App\Event\EventEditor;
use App\Event\Invitation\InvitationManager;
use App\Event\Report\Enum\ReportReason;
use App\Event\Seo\EventStructuredData;
use App\Event\Series\EventSeriesManager;
use App\Event\Team\EventTeam;
use App\Event\Waitlist\WaitlistManager;
use App\Form\Event\EventReportForm;
use App\Membership\Enum\PlanFeature;
use App\Membership\EventQuota;
use App\Membership\MembershipPlans;
use App\Memory\MemoryAccess;
use App\Question\PublicQuestionManager;
use App\Repository\EventRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/', name: 'event_')]
class EventController extends BaseController
{
    private const STEP_PATTERN = '[1-4]';

    private const CANCEL_CSRF_ID = 'event_create_cancel';

    #[Route('/events/new/{step}', name: 'create', methods: ['GET', 'POST'], requirements: ['step' => self::STEP_PATTERN])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function create(Request $request, int $step): Response
    {
        $drafts = $this->drafts();
        $editor = $this->get(EventEditor::class);

        if (!$drafts->isReachable($step)) {
            return $this->redirectToRoute('event_create', ['step' => $drafts->firstIncompleteStep()]);
        }

        $form = $this->createForm(EventEditor::STEPS[$step], $drafts->data($step), $step === EventEditor::STEP_INFO ? ['repeatable' => $this->get(MembershipPlans::class)->allows($this->getUser(), PlanFeature::Dates)] : []);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $errors = $editor->validate($step, $data, null, $this->getUser());

            foreach ($errors as $field => $message) {
                $form->get($field)->addError(new FormError($message));
            }

            if ($errors === []) {
                $drafts->save($step, $data, $form->has('cover') ? $form->get('cover')->getData() : null);

                if ($step < $drafts->lastStep()) {
                    return $this->redirectToRoute('event_create', ['step' => $step + 1]);
                }

                $event = $drafts->publish($this->getUser());
                $this->addFlash('success', 'event.create.success.' . $event->getStatus()->value);

                return $this->redirectToRoute($event->getNeedList() === [] ? 'event_show' : 'my_event_providers', ['slug' => $event->getSlug()]);
            }
        }

        return $this->renderPage('event/create.html.twig', [
            'form' => $form,
            'step' => $step,
            'steps' => array_keys(EventEditor::STEPS),
            'quota' => $this->get(EventQuota::class)->usage($this->getUser()),
            'cover' => $drafts->cover(),
            'cancelCsrfId' => self::CANCEL_CSRF_ID,
            'locality' => $form->has('locality') ? $editor->locality($form->get('locality')->getData()) : null,
        ]);
    }

    #[Route('/events/new/cancel', name: 'create_cancel', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function cancel(Request $request): Response
    {
        if (!$this->isCsrfTokenValid(self::CANCEL_CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate(null));

            return $this->redirectToRoute('event_create', ['step' => 1]);
        }

        $this->drafts()->discard();

        return $this->redirectToRoute('home_index');
    }

    #[Route('/events/{slug}', name: 'show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(Request $request, string $slug): Response
    {
        $event = $this->get(EventRepository::class)->findOneBySlug($slug);

        if ($event === null || (!$event->isVisibleTo($this->getUser()) && !$this->get(EventTeam::class)->isMember($event, $this->getUser()))) {
            throw new NotFoundException('event.not_found');
        }

        $availability = $this->get(EventAvailability::class);
        $invitations = $this->get(InvitationManager::class);
        $user = $this->getUser();
        $invited = $invitations->isAllowed($event, $user);

        $remaining = $availability->remaining($event);

        if ($event->isListed() && !$event->isOrganizedBy($user)) {
            $this->get(AudienceRecorder::class)->view(AudienceSubject::Event, (int) $event->getId(), $request);
        }

        return $this->renderPage('event/show.html.twig', [
            'event' => $event,
            'remaining' => $remaining,
            'structuredData' => $this->get(EventStructuredData::class)->encode($event, $remaining),
            'participantLimit' => $availability->participantLimit($event),
            'bookable' => $invited && $availability->isBookable($event),
            'invited' => $invited,
            'addressVisible' => $invitations->canSeeAddress($event, $user),
            'waitlist' => $invited ? $this->get(WaitlistManager::class)->status($event, $user) : null,
            'dates' => $this->get(EventSeriesManager::class)->otherDates($event),
            'questions' => $this->get(PublicQuestionManager::class)->list($event),
            'reasons' => ReportReason::cases(),
            'memories' => $this->get(MemoryAccess::class)->canOpen($event, $user),
            'reportForm' => $user !== null && $event->getOrganizer()?->getId() === $user->getId()
                ? null
                : $this->createForm(EventReportForm::class, null, ['guest' => $user === null]),
        ]);
    }

    private function drafts(): EventDraftManager
    {
        return $this->get(EventDraftManager::class);
    }
}