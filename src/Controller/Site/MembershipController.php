<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\User;
use App\Membership\EventQuota;
use App\Membership\MembershipManager;
use App\Membership\MembershipPlans;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\Wallet\WalletManager;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/plans', name: 'membership_')]
class MembershipController extends BaseController
{
    private const CSRF_ID = 'membership';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $plans = $this->get(MembershipPlans::class);
        $offered = $plans->offered();
        $user = $this->getUser();
        $member = $user instanceof User ? $user : null;
        $membership = $member === null ? null : $plans->membership($member);

        return $this->renderPage('membership/index.html.twig', [
            'plans' => $offered,
            'features' => $plans->featuresOf($offered),
            'membership' => $membership,
            'current' => $member === null ? null : $plans->current($member),
            'quota' => $member === null ? null : $this->get(EventQuota::class)->usage($member),
            'balance' => $member === null ? 0 : $this->get(WalletManager::class)->balance($member),
            'refundable' => $this->memberships()->refundable($membership),
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/{id}', name: 'subscribe', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function subscribe(Request $request, int $id): Response
    {
        return $this->change($request, 'subscribed', fn (User $user) => $this->memberships()->subscribe($user, $id, (int) $request->request->getString('price')));
    }

    #[Route('/renewal/stop', name: 'stop', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function stop(Request $request): Response
    {
        return $this->change($request, 'stopped', fn (User $user) => $this->memberships()->stopRenewal($user));
    }

    #[Route('/renewal/resume', name: 'resume', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function resume(Request $request): Response
    {
        return $this->change($request, 'resumed', fn (User $user) => $this->memberships()->resumeRenewal($user));
    }

    private function change(Request $request, string $message, Closure $action): Response
    {
        try {
            if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $action($this->getUser());
            $this->addFlash('success', 'membership.flash.' . $message);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirectToRoute('membership_index');
    }

    private function memberships(): MembershipManager
    {
        return $this->get(MembershipManager::class);
    }
}
