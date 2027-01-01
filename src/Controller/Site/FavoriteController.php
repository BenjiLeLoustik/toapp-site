<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\AjaxController;
use App\Controller\BaseController;
use App\Event\Favorite\FavoriteManager;
use App\Profile\FollowManager;
use App\Repository\EventRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class FavoriteController extends BaseController
{
    #[Route('/favorites', name: 'favorite_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->list('events');
    }

    #[Route('/favorites/organizers', name: 'favorite_organizers', methods: ['GET'])]
    public function organizers(): Response
    {
        return $this->list('organizers');
    }

    #[Route('/events/{slug}/favorite', name: 'event_favorite_toggle', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function toggle(Request $request, string $slug): Response
    {
        $ajax = $request->headers->get('X-Requested-With') === 'XMLHttpRequest';

        try {
            $event = $this->get(EventRepository::class)->findOneBySlug($slug) ?? throw new NotFoundException('event.not_found');
            $favorite = $this->favorites()->toggle($this->getUser(), $event);
        } catch (AppException $exception) {
            $message = $this->get(ExceptionTranslator::class)->translate($exception);

            if ($ajax) {
                return $this->json(['error' => $message], $exception->getStatusCode());
            }

            $this->addFlash('danger', $message);

            return $this->back($request, $slug);
        }

        if ($ajax) {
            return $this->json(['favorite' => $favorite]);
        }

        return $this->back($request, $slug);
    }

    private function list(string $tab): Response
    {
        return $this->renderPage('favorite/index.html.twig', [
            'tab' => $tab,
            'events' => $this->favorites()->events($this->getUser()),
            'organizers' => $this->get(FollowManager::class)->followed($this->getUser()),
        ]);
    }

    private function back(Request $request, string $slug): Response
    {
        $referer = (string) $request->headers->get('Referer', '');

        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('event_show', ['slug' => $slug]);
    }

    private function favorites(): FavoriteManager
    {
        return $this->get(FavoriteManager::class);
    }
}
