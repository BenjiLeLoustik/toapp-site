<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Payment\StripeClient;
use App\Wallet\Purchase\PurchaseReversals;
use App\Wallet\Purchase\TikoPurchaseManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class StripeWebhookController extends BaseController
{
    public const PATH = '/webhooks/stripe';

    public const ROUTE = 'webhook_stripe';

    #[Route(self::PATH, name: self::ROUTE, methods: ['POST'])]
    public function index(Request $request, StripeClient $stripe, TikoPurchaseManager $purchases, PurchaseReversals $reversals): Response
    {
        $event = $stripe->event($request->getContent(), (string) $request->headers->get('Stripe-Signature'));

        if ($event === null) {
            return new Response('', 400);
        }

        $purchases->handle($event);

        return new Response('', $reversals->handle($event) ? 204 : 503);
    }
}
