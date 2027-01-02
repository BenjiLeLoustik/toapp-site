<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Event\Boost\BoostManager;
use App\Event\EventManager;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlans;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\Wallet\WalletManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/my-events/{slug}/boost', name: 'event_boost_', requirements: ['slug' => self::SLUG_PATTERN])]
#[IsGranted('IS_AUTHENTICATED')]
class EventBoostController extends BaseController
{
    private const CSRF_ID = 'event_boost';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(string $slug, BoostManager $boosts, WalletManager $wallets): Response
    {
        $event = $this->get(EventManager::class)->find($slug, $this->getUser());

        return $this->renderPage('my_event/boost.html.twig', [
            'event' => $event,
            'allowed' => $this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::Boosts),
            'open' => $boosts->isOpen(),
            'eligible' => $boosts->isEligible($event),
            'offers' => $boosts->offers($event),
            'included' => $boosts->included($event),
            'refundable' => $boosts->refundable($event),
            'history' => $boosts->history($event),
            'balance' => $wallets->balance($this->getUser()),
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/{id}', name: 'buy', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => '\d+'])]
    public function buy(Request $request, string $slug, int $id, BoostManager $boosts): Response
    {
        $event = $this->get(EventManager::class)->find($slug, $this->getUser());

        try {
            if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            if (!$this->get(MembershipPlans::class)->allows($event->getOrganizer(), PlanFeature::Boosts)) {
                throw new BadRequestException('membership.feature');
            }

            $boosts->buy($event, $this->getUser(), $id, (int) $request->request->getString('price'));
            $this->addFlash('success', 'my_event.boost.success');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirectToRoute('event_boost_index', ['slug' => $slug]);
    }
}
