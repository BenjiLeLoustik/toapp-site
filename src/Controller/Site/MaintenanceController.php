<?php

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Middleware\MaintenanceMiddleware;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class MaintenanceController extends BaseController
{
    #[Route(MaintenanceMiddleware::PATH, name: MaintenanceMiddleware::ROUTE, methods: ['GET'])]
    public function index(): Response
    {
        $maintenance = $this->website()->maintenance();
        $headers = ['Cache-Control' => 'no-store'];

        if ($maintenance?->getEndsAt() !== null) {
            $headers['Retry-After'] = (string) max(0, $maintenance->getEndsAt()->getTimestamp() - time());
        }

        return $this->renderPage('maintenance/index.html.twig', [
            'maintenance' => $maintenance,
            'translation' => $maintenance?->translate(),
        ], 503, $headers);
    }
}