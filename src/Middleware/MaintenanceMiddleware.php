<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Website\WebsiteContext;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\RedirectResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Middleware\Attribute\AsMiddleware;
use NeoPHP\Component\Middleware\Contract\MiddlewareInterface;
use NeoPHP\Component\Middleware\Contract\RequestHandlerInterface;
use NeoPHP\Component\Routing\RoutingManagerInterface;

#[AsMiddleware(name: 'maintenance', global: true, priority: 100)]
class MaintenanceMiddleware implements MiddlewareInterface
{
    public const PATH = '/maintenance';

    public const ROUTE = 'maintenance_index';

    private const HOME_ROUTE = 'home_index';

    private const EXCLUDED_DIRECTORIES = ['/admin', '/ajax', '/builds', '/login', '/logout', '/webhooks'];

    private const EXCLUDED_FILES = ['/favicon.ico', '/robots.txt'];

    public function __construct(
        private WebsiteContext $website,
        private RoutingManagerInterface $routing,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        $path = $request->getPath();

        if ($this->isExcluded($path)) {
            return $handler->handle($request);
        }

        $maintenance = $this->website->maintenance();
        $onMaintenancePage = $this->isMaintenancePage($path);

        if ($maintenance === null) {
            return $onMaintenancePage ? $this->redirectTo(self::HOME_ROUTE) : $handler->handle($request);
        }

        if ($onMaintenancePage || $maintenance->allows($request->getClientIp())) {
            return $handler->handle($request);
        }

        return $this->redirectTo(self::ROUTE);
    }

    private function isMaintenancePage(string $path): bool
    {
        return rtrim($path, '/') === self::PATH;
    }

    private function isExcluded(string $path): bool
    {
        if (str_starts_with($path, '/_') || in_array($path, self::EXCLUDED_FILES, true)) {
            return true;
        }

        foreach (self::EXCLUDED_DIRECTORIES as $directory) {
            if ($path === $directory || str_starts_with($path, $directory . '/')) {
                return true;
            }
        }

        return false;
    }

    private function redirectTo(string $route): RedirectResponse
    {
        return new RedirectResponse($this->routing->generate($route), 302, ['Cache-Control' => 'no-store']);
    }
}