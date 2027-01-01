<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controller\Site\StripeWebhookController;
use App\Entity\User;
use NeoPHP\Component\Api\RateLimiter\RateLimiterFactory;
use NeoPHP\Component\Http\Exception\TooManyRequestsHttpException;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Middleware\Attribute\AsMiddleware;
use NeoPHP\Component\Middleware\Contract\MiddlewareInterface;
use NeoPHP\Component\Middleware\Contract\RequestHandlerInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

#[AsMiddleware(name: 'form_throttle', global: true, priority: 80)]
class FormThrottleMiddleware implements MiddlewareInterface
{
    private const GLOBAL_LIMITER = 'form_post';

    private const ADMIN_PREFIX = 'admin_';

    private const ROUTES = [
        'security_register' => ['register', true],
        'security_two_factor' => ['two_factor', true],
        'settings_email' => ['email_change', false],
        'reservation_create' => ['reservation', false],
        'event_promo_code_check' => ['promo_code', false],
        'pwa_device' => ['push_device', false],
        'reservation_send' => ['ticket_send', false],
        'event_create' => ['event_create', false],
        'event_review_edit' => ['review', false],
        'event_invitation_index' => ['invitation', false],
        'event_invitation_resend' => ['ticket_send', false],
        'event_favorite_toggle' => ['favorite', false],
        'service_request_create' => ['service_request', false],
        'service_request_message' => ['service_request_message', false],
        'service_request_offer' => ['service_request_message', false],
        'store_coupon' => ['promo_code', false],
        'wallet_buy' => ['shop', false],
        'wallet_withdraw' => ['withdrawal', false],
        'wallet_payout_start' => ['withdrawal', false],
        'event_waitlist_join' => ['waitlist', false],
        'profile_like' => ['favorite', false],
    ];

    public function __construct(
        private RateLimiterFactory $limiters,
        private SecurityManagerInterface $security,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        $route = (string) $request->attributes->get('_route', '');

        if ($request->getMethod() !== 'POST' || $route === '' || $route === StripeWebhookController::ROUTE || str_starts_with($route, self::ADMIN_PREFIX)) {
            return $handler->handle($request);
        }

        $ip = (string) $request->getClientIp();
        $this->consume(self::GLOBAL_LIMITER, $ip);

        if (isset(self::ROUTES[$route])) {
            [$limiter, $byIp] = self::ROUTES[$route];
            $user = $this->security->getUser();
            $this->consume($limiter, $byIp || !$user instanceof User ? 'ip:' . $ip : 'user:' . $user->getId());
        }

        return $handler->handle($request);
    }

    private function consume(string $limiter, string $key): void
    {
        $limit = $this->limiters->create($limiter, $key)->consume(1);

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException($limit->getRetryAfterSeconds());
        }
    }
}
