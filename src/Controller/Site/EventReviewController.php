<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\Review\ReviewForm;
use App\Review\ReviewManager;
use App\Review\TrustScore;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/events/{slug}/reviews', name: 'event_review_', requirements: ['slug' => self::SLUG_PATTERN])]
#[IsGranted('IS_AUTHENTICATED')]
class EventReviewController extends BaseController
{
    private const PUBLIC_ID_PATTERN = '[a-f0-9]{16}';

    private const CSRF_ID = 'event_review_remove';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(string $slug): Response
    {
        $event = $this->reviews()->find($slug, $this->getUser());
        $overview = $this->reviews()->overview($event, $this->getUser());

        $this->get(TrustScore::class)->preload(array_filter([$overview['organizer'], ...$overview['participants']]));

        return $this->renderPage('review/index.html.twig', [
            'event' => $event,
            ...$overview,
        ]);
    }

    #[Route('/{publicId}', name: 'edit', methods: ['GET', 'POST'], requirements: ['slug' => self::SLUG_PATTERN, 'publicId' => self::PUBLIC_ID_PATTERN])]
    public function edit(Request $request, string $slug, string $publicId): Response
    {
        $reviews = $this->reviews();
        $user = $this->getUser();
        $event = $reviews->find($slug, $user);
        $target = $reviews->target($event, $user, $publicId);
        $review = $reviews->review($event, $user, $target);
        $form = $this->createForm(ReviewForm::class, $review === null ? null : [
            'rating' => (string) $review->getRating(),
            'comment' => $review->getComment(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                $reviews->save($event, $user, $target, (int) $data['rating'], $data['comment'] ?? null);
                $this->addFlash('success', 'review.saved');

                return $this->redirectToRoute('event_review_index', ['slug' => $slug]);
            } catch (AppException $exception) {
                $form->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('review/edit.html.twig', [
            'event' => $event,
            'target' => $target,
            'review' => $review,
            'form' => $form,
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/{publicId}/remove', name: 'remove', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'publicId' => self::PUBLIC_ID_PATTERN])]
    public function remove(Request $request, string $slug, string $publicId): Response
    {
        $event = $this->reviews()->find($slug, $this->getUser());
        $redirect = $this->redirectToRoute('event_review_index', ['slug' => $slug]);

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $redirect;
        }

        try {
            $this->reviews()->remove($event, $this->getUser(), $this->reviews()->target($event, $this->getUser(), $publicId));
            $this->addFlash('success', 'review.removed');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $redirect;
    }

    private function reviews(): ReviewManager
    {
        return $this->get(ReviewManager::class);
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
