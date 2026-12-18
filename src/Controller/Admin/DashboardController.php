<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AdminBaseController;
use App\Dashboard\DashboardData;
use App\Dashboard\Enum\DashboardWidget;
use App\Entity\User;
use App\Statistics\Enum\StatisticsPeriod;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'dashboard_')]
class DashboardController extends AdminBaseController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request, DashboardData $data): Response
    {
        $period = StatisticsPeriod::tryFrom($request->query->getString('period')) ?? StatisticsPeriod::default();
        $widgets = $this->widgets();
        $zones = array_fill_keys(DashboardWidget::ZONES, []);
        $shortcuts = [];

        foreach ($widgets as $widget) {
            if ($widget === DashboardWidget::Shortcuts) {
                $shortcuts = $data->load($widget, $period);
            } else {
                $zones[$widget->zone()][] = ['type' => $widget, 'data' => $data->load($widget, $period)];
            }
        }

        return $this->renderPage('dashboard/index.html.twig', [
            'zones' => $zones,
            'shortcuts' => $shortcuts,
            'period' => $period,
            'periods' => array_filter($widgets, static fn (DashboardWidget $widget): bool => $widget->hasPeriod()) === [] ? [] : StatisticsPeriod::cases(),
            'maintenance' => $this->website()->maintenance(),
            'clientIp' => $request->getClientIp(),
        ]);
    }

    private function widgets(): array
    {
        $user = $this->getUser();
        $role = $user instanceof User ? $user->getAdminRole() : null;

        return array_values(array_filter(
            $role?->getDashboard() ?? [],
            fn (DashboardWidget $widget): bool => $widget->permission() === null || $this->isGranted($widget->permission()->value),
        ));
    }
}
