<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Audience\UserStatistics;
use App\Controller\BaseController;
use App\Membership\Enum\PlanFeature;
use App\Membership\MembershipPlans;
use App\Statistics\Enum\StatisticsPeriod;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class StatisticsController extends BaseController
{
    #[Route('/statistics', name: 'statistics_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        if (!$this->get(MembershipPlans::class)->allows($this->getUser(), PlanFeature::Statistics)) {
            return $this->renderPage('statistics/locked.html.twig');
        }

        $period = StatisticsPeriod::tryFrom($request->query->getString('period')) ?? StatisticsPeriod::default();

        return $this->renderPage('statistics/index.html.twig', [
            'period' => $period,
            'periods' => StatisticsPeriod::cases(),
        ] + $this->get(UserStatistics::class)->overview($this->getUser(), $period, $request->query->getString('item')));
    }
}
