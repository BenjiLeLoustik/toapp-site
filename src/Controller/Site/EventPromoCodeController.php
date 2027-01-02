<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\AjaxController;
use App\Controller\BaseController;
use App\Entity\Event;
use App\Event\EventManager;
use App\Event\Invitation\InvitationManager;
use App\Event\Promo\PromoCodeManager;
use App\Form\Event\EventPromoCodeForm;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlans;
use App\Repository\EventRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/', name: 'event_promo_code_')]
#[IsGranted('IS_AUTHENTICATED')]
class EventPromoCodeController extends BaseController
{
    private const CSRF_ID = 'event_promo_code_action';

    private const ID_PATTERN = '\d+';

    #[Route('/my-events/{slug}/promo-codes', name: 'index', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function index(Request $request, string $slug): Response
    {
        return $this->form($request, $this->event($slug), null);
    }

    #[Route('/my-events/{slug}/promo-codes/{id}', name: 'edit', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => self::ID_PATTERN])]
    public function edit(Request $request, string $slug, int $id): Response
    {
        return $this->form($request, $this->event($slug), $id);
    }

    #[Route('/my-events/{slug}/promo-codes/{id}/toggle', name: 'toggle', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => self::ID_PATTERN])]
    public function toggle(Request $request, string $slug, int $id): Response
    {
        return $this->perform($request, $slug, 'my_event.promo_codes.saved', function (Event $event) use ($id): void {
            if (!$this->isAllowed($event) && !$this->codes()->find($event, $id)->isEnabled()) {
                throw new BadRequestException('membership.feature');
            }

            $this->codes()->toggle($event, $id);
        });
    }

    #[Route('/my-events/{slug}/promo-codes/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => self::ID_PATTERN])]
    public function delete(Request $request, string $slug, int $id): Response
    {
        return $this->perform($request, $slug, 'my_event.promo_codes.deleted', fn (Event $event) => $this->codes()->delete($event, $id));
    }

    #[Route('/events/{slug}/promo-code', name: 'check', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function check(Request $request, string $slug): Response
    {
        try {
            $event = $this->get(EventRepository::class)->findOneBySlug($slug);

            if ($event === null || !$event->isVisibleTo($this->getUser())) {
                throw new NotFoundException('event.not_found');
            }

            $this->get(InvitationManager::class)->assertInvited($event, $this->getUser());

            return $this->json($this->codes()->describe($event, $request->request->getString('code')));
        } catch (AppException $exception) {
            return $this->json(['error' => $this->errorMessage($exception)], $exception->getStatusCode());
        }
    }

    private function form(Request $request, Event $event, ?int $id): Response
    {
        $code = $id === null ? null : $this->codes()->find($event, $id);
        $form = $this->createForm(EventPromoCodeForm::class, $this->codes()->data($code), ['series' => $event->getSeries() !== null]);
        $form->handleRequest($request);
        $allowed = $this->isAllowed($event);

        if ($allowed && $form->isSubmitted() && $form->isValid()) {
            try {
                $this->codes()->save($event, $form->getData(), $code);
                $this->addFlash('success', 'my_event.promo_codes.saved');

                return $this->redirectToRoute('event_promo_code_index', ['slug' => $event->getSlug()]);
            } catch (BadRequestException $exception) {
                $form->get($exception->getTranslationKey() === 'promo_code.rate' ? 'value' : 'code')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('my_event/promo_codes.html.twig', [
            'event' => $event,
            'form' => $form,
            'edited' => $code,
            'rows' => $this->codes()->overview($event),
            'allowed' => $allowed,
            'csrfId' => self::CSRF_ID,
        ]);
    }

    private function perform(Request $request, string $slug, string $success, Closure $action): Response
    {
        $event = $this->event($slug);

        try {
            if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $action($event);
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute('event_promo_code_index', ['slug' => $slug]);
    }

    private function isAllowed(Event $event): bool
    {
        return $this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::PromoCodes);
    }

    private function event(string $slug): Event
    {
        return $this->get(EventManager::class)->find($slug, $this->getUser());
    }

    private function errorMessage(AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }

    private function codes(): PromoCodeManager
    {
        return $this->get(PromoCodeManager::class);
    }
}
