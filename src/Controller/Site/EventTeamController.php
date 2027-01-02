<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Event;
use App\Event\EventManager;
use App\Event\Team\Enum\TeamRole;
use App\Event\Team\TeamManager;
use App\Form\Event\EventCollaboratorForm;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlans;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/', name: 'event_team_')]
#[IsGranted('IS_AUTHENTICATED')]
class EventTeamController extends BaseController
{
    public const CSRF_ID = 'event_team_action';

    private const TOKEN_PATTERN = '[a-f0-9]{64}';

    private const ID_PATTERN = '\d+';

    #[Route('/my-events/{slug}/team', name: 'index', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function index(Request $request, string $slug): Response
    {
        $event = $this->event($slug);
        $form = $this->createForm(EventCollaboratorForm::class, [
            'role' => TeamRole::Scanner->value,
            'allDates' => true,
        ], ['series' => $event->getSeries() !== null]);
        $form->handleRequest($request);
        $allowed = $this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::Team);

        if ($allowed && $form->isSubmitted() && $form->isValid()) {
            try {
                $this->team()->invite($event, $form->getData());
                $this->addFlash('success', 'my_event.team.sent');

                return $this->redirectToRoute('event_team_index', ['slug' => $slug]);
            } catch (RuntimeException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));

                return $this->redirectToRoute('event_team_index', ['slug' => $slug]);
            } catch (BadRequestException $exception) {
                $form->get('email')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('my_event/team.html.twig', [
            'event' => $event,
            'form' => $form,
            'rows' => $this->team()->overview($event),
            'allowed' => $allowed,
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/my-events/{slug}/team/{id}/{action}', name: 'update', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => self::ID_PATTERN, 'action' => 'resend|role|remove'])]
    public function update(Request $request, string $slug, int $id, string $action): Response
    {
        return $this->perform($request, 'my_event.team.' . $action . '_success', function () use ($slug, $id, $action): void {
            $event = $this->event($slug);

            if ($action !== 'remove' && !$this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::Team)) {
                throw new BadRequestException('membership.feature');
            }

            match ($action) {
                'resend' => $this->team()->resend($event, $id),
                'role' => $this->team()->changeRole($event, $id),
                'remove' => $this->team()->remove($event, $id),
            };
        }, 'event_team_index', ['slug' => $slug]);
    }

    #[Route('/my-events/{slug}/leave', name: 'leave', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function leave(Request $request, string $slug): Response
    {
        return $this->perform($request, 'my_event.team.left', function () use ($slug): void {
            $this->team()->leave($this->get(EventManager::class)->find($slug, $this->getUser(), TeamRole::Scanner), $this->getUser());
        }, 'my_event_index');
    }

    #[Route('/team-invitations/{token}', name: 'invitation', methods: ['GET'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function invitation(string $token): Response
    {
        try {
            $collaborator = $this->team()->invitation($token, $this->getUser());
        } catch (BadRequestException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));

            return $this->redirectToRoute('my_event_index');
        }

        return $collaborator->isAccepted()
            ? $this->redirectToRoute('my_event_index')
            : $this->renderPage('my_event/team_invitation.html.twig', [
                'event' => $collaborator->getEvent(),
                'collaborator' => $collaborator,
                'csrfId' => self::CSRF_ID,
            ]);
    }

    #[Route('/team-invitations/{token}/{answer}', name: 'answer', methods: ['POST'], requirements: ['token' => self::TOKEN_PATTERN, 'answer' => 'accept|decline'])]
    public function answer(Request $request, string $token, string $answer): Response
    {
        return $this->perform(
            $request,
            'my_event.team.' . $answer . '_success',
            fn () => $this->team()->answer($token, $this->getUser(), $answer === 'accept'),
            'my_event_index',
        );
    }

    private function perform(Request $request, string $success, Closure $action, string $route, array $parameters = []): Response
    {
        try {
            if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $action();
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute($route, $parameters);
    }

    private function event(string $slug): Event
    {
        return $this->get(EventManager::class)->find($slug, $this->getUser(), TeamRole::Owner);
    }

    private function errorMessage(AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function team(): TeamManager
    {
        return $this->get(TeamManager::class);
    }
}
