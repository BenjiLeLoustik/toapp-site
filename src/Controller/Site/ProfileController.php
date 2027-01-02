<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Audience\AudienceRecorder;
use App\Audience\Enum\AudienceSubject;
use App\Controller\AjaxController;
use App\Controller\BaseController;
use App\Form\Profile\UserReportForm;
use App\Profile\FollowManager;
use App\Profile\ProfileManager;
use App\Profile\ProfilePlaces;
use App\Profile\Report\Enum\UserReportReason;
use App\Profile\Report\UserReportManager;
use App\Provider\ProviderManager;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/members', name: 'profile_')]
class ProfileController extends BaseController
{
    private const PUBLIC_ID_PATTERN = '[a-f0-9]{16}';

    private const CSRF_ID = 'profile_vote';

    #[Route('/{publicId}', name: 'show', methods: ['GET'], requirements: ['publicId' => self::PUBLIC_ID_PATTERN])]
    public function show(Request $request, string $publicId): Response
    {
        $profiles = $this->profiles();
        $user = $profiles->find($publicId);

        $provider = $user->isProvider() ? $this->get(ProviderManager::class)->forOwner($user) : null;
        $provider = $provider !== null && ($provider->isApproved() || $provider->isOwnedBy($this->getUser())) ? $provider : null;

        $overview = $profiles->overview($user, $this->getUser());
        $follows = $this->get(FollowManager::class);

        if ($this->getUser()?->getId() !== $user->getId()) {
            $this->get(AudienceRecorder::class)->view(AudienceSubject::Profile, (int) $user->getId(), $request);
        }

        return $this->renderPage('profile/show.html.twig', [
            ...$overview,
            'provider' => $provider,
            'places' => $this->get(ProfilePlaces::class)->list($user, $provider),
            'followers' => $follows->countFollowers($user),
            'csrfId' => self::CSRF_ID,
            'reasons' => UserReportReason::cases(),
            'reportForm' => $this->getUser() === null ? null : $this->createForm(UserReportForm::class),
        ]);
    }

    #[Route('/{publicId}/report', name: 'report', methods: ['POST'], requirements: ['publicId' => self::PUBLIC_ID_PATTERN])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function report(Request $request, string $publicId): Response
    {
        $user = $this->profiles()->find($publicId);
        $form = $this->createForm(UserReportForm::class);
        $form->handleRequest($request);

        try {
            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('member_report.invalid');
            }

            $this->get(UserReportManager::class)->submit($this->getUser(), $user, $form->getData());
            $this->addFlash('success', 'event.report.sent');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirectToRoute('profile_show', ['publicId' => $publicId]);
    }

    #[Route('/{publicId}/like', name: 'like', methods: ['POST'], requirements: ['publicId' => self::PUBLIC_ID_PATTERN])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function like(Request $request, string $publicId): Response
    {
        return $this->perform($request, $publicId, function () use ($publicId): ?string {
            $this->profiles()->toggleLike($this->getUser(), $this->profiles()->find($publicId));

            return null;
        });
    }

    #[Route('/{publicId}/follow', name: 'follow', methods: ['POST'], requirements: ['publicId' => self::PUBLIC_ID_PATTERN])]
    #[IsGranted('IS_AUTHENTICATED')]
    #[Csrf(AjaxController::CSRF_ID)]
    public function follow(Request $request, string $publicId): Response
    {
        $ajax = $request->isXmlHttpRequest();
        $follows = $this->get(FollowManager::class);

        try {
            $organizer = $this->profiles()->find($publicId);
            $following = $follows->toggle($this->getUser(), $organizer);
        } catch (AppException $exception) {
            $message = $this->get(ExceptionTranslator::class)->translate($exception);

            if ($ajax) {
                return $this->json(['error' => $message], $exception->getStatusCode());
            }

            $this->addFlash('danger', $message);

            return $this->back($request, $publicId);
        }

        if ($ajax) {
            return $this->json(['following' => $following, 'followers' => $follows->countFollowers($organizer)]);
        }

        return $this->back($request, $publicId);
    }

    private function back(Request $request, string $publicId): Response
    {
        $referer = (string) $request->headers->get('Referer', '');

        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('profile_show', ['publicId' => $publicId]);
    }

    private function perform(Request $request, string $publicId, Closure $action): Response
    {
        $redirect = $this->redirectToRoute('profile_show', ['publicId' => $publicId]);
        $translator = $this->get(ExceptionTranslator::class);

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $translator->translate(null));

            return $redirect;
        }

        try {
            $success = $action();

            if ($success !== null) {
                $this->addFlash('success', $success);
            }
        } catch (AppException $exception) {
            $this->addFlash('danger', $translator->translate($exception));
        }

        return $redirect;
    }

    private function profiles(): ProfileManager
    {
        return $this->get(ProfileManager::class);
    }
}
