<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Entity\User;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Middleware\Attribute\AsMiddleware;
use NeoPHP\Component\Middleware\Contract\MiddlewareInterface;
use NeoPHP\Component\Middleware\Contract\RequestHandlerInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

#[AsMiddleware(name: 'blocked_user', global: true, priority: 90)]
class BlockedUserMiddleware implements MiddlewareInterface
{
    public function __construct(
        private SecurityManagerInterface $security,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        $user = $this->security->getUser();

        if ($user instanceof User && $user->isBlocked()) {
            return $this->security->logout();
        }

        return $handler->handle($request);
    }
}
