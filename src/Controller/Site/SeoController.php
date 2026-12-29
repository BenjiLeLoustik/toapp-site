<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Website\Sitemap;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Component\Routing\RoutingManagerInterface;

#[Route('/', name: 'seo_')]
class SeoController extends BaseController
{
    private const DISALLOWED = [
        '/admin', '/settings', '/my-events', '/my-tickets', '/reservations', '/invitations', '/team-invitations', '/events/new',
        '/forgot-password', '/reset-password', '/2fa', '/cart', '/checkout', '/orders', '/wallet',
    ];

    #[Route('/robots.txt', name: 'robots', methods: ['GET'])]
    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        foreach (self::DISALLOWED as $path) {
            $lines[] = 'Disallow: ' . $path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: ' . $this->get(RoutingManagerInterface::class)->generate('seo_sitemap', [], true);

        return new Response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    #[Route('/sitemap.xml', name: 'sitemap', methods: ['GET'])]
    public function sitemap(): Response
    {
        return $this->render('site/seo/sitemap.xml.twig', [
            'entries' => $this->get(Sitemap::class)->entries(),
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
