<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Event;
use App\Event\Waitlist\WaitlistManager;
use App\Repository\EventRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/events/{slug}/waitlist', name: 'event_waitlist_', requirements: ['slug' => self::SLUG_PATTERN])]
#[IsGranted('IS_AUTHENTICATED')]
class EventWaitlistController extends BaseController
{
    public const CSRF_ID = 'event_waitlist';

    #[Route('', name: 'join', methods: ['POST'])]
    public function join(Request $request, string $slug): Response
    {
        return $this->perform($request, $slug, 'waitlist.joined', function (WaitlistManager $waitlist, Event $event): void {
            $waitlist->join($event, $this->getUser());
        });
    }

    #[Route('/leave', name: 'leave', methods: ['POST'])]
    public function leave(Request $request, string $slug): Response
    {
        return $this->perform($request, $slug, 'waitlist.left', function (WaitlistManager $waitlist, Event $event): void {
            $waitlist->leave($event, $this->getUser());
        });
    }

    private function perform(Request $request, string $slug, string $success, Closure $action): Response
    {
        $translator = $this->get(ExceptionTranslator::class);
        $redirect = $this->redirectToRoute('event_show', ['slug' => $slug]);

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $translator->translate(null));

            return $redirect;
        }

        try {
            $event = $this->get(EventRepository::class)->findOneBySlug($slug);

            if ($event === null || !$event->isVisibleTo($this->getUser())) {
                throw new NotFoundException('event.not_found');
            }

            $action($this->get(WaitlistManager::class), $event);
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $translator->translate($exception));
        }

        return $redirect;
    }
}
