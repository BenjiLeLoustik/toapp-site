<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Access\Enum\AdminPermission;
use App\Audience\AudienceRecorder;
use App\Audience\Enum\AudienceSubject;
use App\Controller\BaseController;
use App\Provider\ProviderManager;
use App\Provider\Review\ProviderReviewManager;
use App\Question\PublicQuestionManager;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

class ProviderController extends BaseController
{
    private const CSRF_REPLY = 'provider_review_reply';

    #[Route('/providers/{slug}', name: 'provider_show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(Request $request, string $slug): Response
    {
        $manager = $this->get(ProviderManager::class);
        $provider = $manager->findVisible($slug, $this->getUser(), $this->isGranted(AdminPermission::Providers->value));

        if ($provider->isApproved() && !$provider->isOwnedBy($this->getUser())) {
            $this->get(AudienceRecorder::class)->view(AudienceSubject::Provider, (int) $provider->getId(), $request);
        }

        return $this->renderPage('provider/show.html.twig', [
            'provider' => $provider,
            'own' => $provider->isOwnedBy($this->getUser()),
            'menu' => $manager->menu($provider),
            'questions' => $this->get(PublicQuestionManager::class)->list($provider),
            'reviews' => $this->get(ProviderReviewManager::class)->overview($provider, $this->getUser(), $request->query->getString('reviews') === 'all'),
            'csrfReply' => self::CSRF_REPLY,
        ]);
    }

    #[Route('/providers/{slug}/reviews/{id}/reply', name: 'provider_review_reply', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function reply(Request $request, string $slug, int $id): Response
    {
        $provider = $this->get(ProviderManager::class)->findVisible($slug, $this->getUser(), false);

        try {
            if (!$this->isCsrfTokenValid(self::CSRF_REPLY, $request->request->getString('_token'))) {
                throw new BadRequestException('establishment_review.invalid');
            }

            $reply = trim($request->request->getString('reply'));
            $this->get(ProviderReviewManager::class)->reply($provider, $this->getUser(), $id, $reply);
            $this->addFlash('success', $reply === '' ? 'establishment.reviews.flash.reply_removed' : 'establishment.reviews.flash.replied');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirect($this->generateUrl('provider_show', ['slug' => $slug]) . '#place-review-' . $id);
    }
}
