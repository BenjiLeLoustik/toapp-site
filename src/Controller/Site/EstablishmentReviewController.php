<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Establishment;
use App\Establishment\EstablishmentManager;
use App\Establishment\Review\EstablishmentReviewManager;
use App\Form\Establishment\EstablishmentReviewForm;
use App\Form\Profile\UserReportForm;
use App\Profile\Report\UserReportManager;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/places/{slug}/reviews', name: 'establishment_review_', requirements: ['slug' => self::SLUG_PATTERN])]
#[IsGranted('IS_AUTHENTICATED')]
class EstablishmentReviewController extends BaseController
{
    public const CSRF_REMOVE = 'establishment_review_remove';

    public const CSRF_REPLY = 'establishment_review_reply';

    #[Route('', name: 'save', methods: ['POST'])]
    public function save(Request $request, string $slug): Response
    {
        $establishment = $this->establishment($slug);
        $form = $this->createForm(EstablishmentReviewForm::class);
        $form->handleRequest($request);

        return $this->attempt($establishment, function () use ($form, $establishment): string {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('establishment_review.invalid');
            }

            $data = $form->getData();
            $this->reviews()->save($establishment, $this->getUser(), (int) $data['rating'], $data['comment'] ?? null);

            return 'establishment.reviews.flash.saved';
        });
    }

    #[Route('/remove', name: 'remove', methods: ['POST'])]
    public function remove(Request $request, string $slug): Response
    {
        $establishment = $this->establishment($slug);

        return $this->attempt($establishment, function () use ($request, $establishment): string {
            $this->assertToken(self::CSRF_REMOVE, $request);
            $this->reviews()->remove($establishment, $this->getUser());

            return 'establishment.reviews.flash.removed';
        });
    }

    #[Route('/{id}/reply', name: 'reply', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => '\d+'])]
    public function reply(Request $request, string $slug, int $id): Response
    {
        $establishment = $this->establishment($slug);

        return $this->attempt($establishment, function () use ($request, $establishment, $id): string {
            $this->assertToken(self::CSRF_REPLY, $request);
            $reply = trim($request->request->getString('reply'));

            if (mb_strlen($reply) > EstablishmentReviewForm::COMMENT_MAX_LENGTH) {
                throw new BadRequestException('establishment_review.reply_too_long');
            }

            $this->reviews()->reply($establishment, $this->getUser(), $id, $reply);

            return $reply === '' ? 'establishment.reviews.flash.reply_removed' : 'establishment.reviews.flash.replied';
        }, '#place-review-' . $id);
    }

    #[Route('/report', name: 'report', methods: ['POST'])]
    public function report(Request $request, string $slug): Response
    {
        $establishment = $this->establishment($slug);
        $form = $this->createForm(UserReportForm::class);
        $form->handleRequest($request);

        return $this->attempt($establishment, function () use ($form, $establishment): string {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('member_report.invalid');
            }

            $data = $form->getData();
            $review = $this->reviews()->find($establishment, (int) ($data['review'] ?? 0));
            $this->get(UserReportManager::class)->submitEstablishmentReview(
                $this->getUser(),
                $review,
                $data,
                $this->generateUrl('establishment_show', ['slug' => $establishment->getSlug()], true) . '#place-review-' . $review->getId(),
            );

            return 'event.report.sent';
        });
    }

    private function attempt(Establishment $establishment, callable $action, string $anchor = '#place-reviews'): Response
    {
        try {
            $this->addFlash('success', $action());
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirect($this->generateUrl('establishment_show', ['slug' => $establishment->getSlug()]) . $anchor);
    }

    private function assertToken(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw new BadRequestException('establishment_review.invalid');
        }
    }

    private function establishment(string $slug): Establishment
    {
        return $this->get(EstablishmentManager::class)->findVisible($slug, $this->getUser(), false);
    }

    private function reviews(): EstablishmentReviewManager
    {
        return $this->get(EstablishmentReviewManager::class);
    }
}
