<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Event;
use App\Event\EventManager;
use App\Event\Invitation\InvitationManager;
use App\Event\Team\Enum\TeamRole;
use App\Form\Event\EventInvitationForm;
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

#[Route('/', name: 'event_invitation_')]
#[IsGranted('IS_AUTHENTICATED')]
class EventInvitationController extends BaseController
{
    private const CSRF_ID = 'event_invitation_action';

    private const TOKEN_PATTERN = '[a-f0-9]{64}';

    private const ID_PATTERN = '\d+';

    #[Route('/my-events/{slug}/invitations', name: 'index', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function index(Request $request, string $slug): Response
    {
        $event = $this->event($slug);
        $form = $this->createForm(EventInvitationForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->invitations()->invite($event, (string) $form->getData()['emails']);
                $this->addFlash('success', 'my_event.invitation.sent');

                return $this->redirectToRoute('event_invitation_index', ['slug' => $slug]);
            } catch (RuntimeException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));

                return $this->redirectToRoute('event_invitation_index', ['slug' => $slug]);
            } catch (BadRequestException $exception) {
                $form->get('emails')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('my_event/invitations.html.twig', [
            'event' => $event,
            'form' => $form,
            'rows' => $this->invitations()->overview($event),
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/my-events/{slug}/invitations/{id}/resend', name: 'resend', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => self::ID_PATTERN])]
    public function resend(Request $request, string $slug, int $id): Response
    {
        return $this->perform($request, $slug, 'my_event.invitation.resent', fn (Event $event) => $this->invitations()->resend($event, $id));
    }

    #[Route('/my-events/{slug}/invitations/{id}/remove', name: 'remove', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => self::ID_PATTERN])]
    public function remove(Request $request, string $slug, int $id): Response
    {
        return $this->perform($request, $slug, 'my_event.invitation.removed', fn (Event $event) => $this->invitations()->remove($event, $id));
    }

    #[Route('/invitations/{token}', name: 'open', methods: ['GET'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function open(string $token): Response
    {
        try {
            $event = $this->invitations()->open($token, $this->getUser());
        } catch (BadRequestException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));

            return $this->redirectToRoute('reservation_index');
        }

        return $this->redirectToRoute('event_show', ['slug' => $event->getSlug()]);
    }

    private function perform(Request $request, string $slug, string $success, Closure $action): Response
    {
        $event = $this->event($slug);
        $redirect = $this->redirectToRoute('event_invitation_index', ['slug' => $slug]);

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $redirect;
        }

        try {
            $action($event);
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $redirect;
    }

    private function event(string $slug): Event
    {
        return $this->get(EventManager::class)->find($slug, $this->getUser(), TeamRole::Manager);
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function invitations(): InvitationManager
    {
        return $this->get(InvitationManager::class);
    }
}
