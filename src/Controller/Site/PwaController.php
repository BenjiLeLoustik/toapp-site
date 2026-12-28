<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\AjaxController;
use App\Controller\BaseController;
use App\Pwa\AppIcon;
use App\Pwa\PushDevices;
use App\Pwa\PushSender;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[Route('/', name: 'pwa_')]
class PwaController extends BaseController
{
    private const COLOR = '#312e81';

    private const BACKGROUND = '#ffffff';

    private const ICON_CACHE = 'public, max-age=86400';

    #[Route('/app-manifest', name: 'manifest', methods: ['GET'])]
    public function manifest(TranslationManagerInterface $translator): Response
    {
        $website = $this->website();

        return new Response((string) json_encode([
            'id' => '/',
            'name' => $website->name(),
            'short_name' => $website->name(),
            'description' => (string) $website->metaDescription(),
            'lang' => $website->locale()?->getCode() ?? 'fr',
            'dir' => $website->direction(),
            'start_url' => $this->generateUrl('home_index'),
            'scope' => '/',
            'display' => 'standalone',
            'theme_color' => self::COLOR,
            'background_color' => self::BACKGROUND,
            'icons' => array_map(fn (int $size): array => [
                'src' => $this->generateUrl('pwa_icon', ['size' => $size]),
                'sizes' => $size . 'x' . $size,
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ], AppIcon::SIZES),
            'shortcuts' => [
                ['name' => $translator->translate('reservation.index.title'), 'url' => $this->generateUrl('reservation_index')],
                ['name' => $translator->translate('my_event.index.title'), 'url' => $this->generateUrl('my_event_index')],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, ['Content-Type' => 'application/manifest+json; charset=UTF-8']);
    }

    #[Route('/app-icon/{size}', name: 'icon', methods: ['GET'], requirements: ['size' => '180|192|512'])]
    public function icon(int $size, AppIcon $icon): Response
    {
        return new Response($icon->render($size), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => self::ICON_CACHE,
        ]);
    }

    #[Route('/service-worker', name: 'worker', methods: ['GET'])]
    public function worker(): Response
    {
        return $this->render('site/pwa/service_worker.js.twig', [], 200, [
            'Content-Type' => 'text/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    #[Route('/offline', name: 'offline', methods: ['GET'])]
    public function offline(): Response
    {
        return $this->render('site/pwa/offline.html.twig');
    }

    #[Route('/settings/notifications/devices/{action}', name: 'device', methods: ['POST'], requirements: ['action' => 'status|add|remove'])]
    #[Csrf(AjaxController::CSRF_ID)]
    #[IsGranted('IS_AUTHENTICATED')]
    public function device(Request $request, string $action, PushDevices $devices, PushSender $sender): Response
    {
        $user = $this->getUser();
        $subscription = $request->toArray();
        $endpoint = is_string($subscription['endpoint'] ?? null) ? $subscription['endpoint'] : '';

        try {
            if ($action === 'add') {
                $devices->register($user, $subscription);
                $sender->welcome($user);
            }

            if ($action === 'remove') {
                $devices->forget($user, $endpoint);
            }

            return $this->json(['active' => $devices->isRegistered($user, $endpoint)]);
        } catch (AppException $exception) {
            return $this->json(['error' => $this->get(ExceptionTranslator::class)->translate($exception)], $exception->getStatusCode());
        }
    }
}
