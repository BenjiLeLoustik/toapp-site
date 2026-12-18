<?php

declare(strict_types=1);

namespace App\Error;

use App\Shared\Exception\TranslatableExceptionInterface;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Csrf\Exception\InvalidCsrfTokenException;
use NeoPHP\Component\Exception\Contract\ExceptionInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\JsonResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Security\Exception\InvalidCsrfTokenException as SecurityCsrfTokenException;
use NeoPHP\Package\Translation\TranslationManagerInterface;
use Throwable;

class ErrorPage
{
    public const STATUSES = [400, 401, 403, 404, 405, 408, 409, 410, 413, 415, 422, 429, 500, 501, 502, 503, 504];

    private const TEMPLATE = 'site/pages/errors.html.twig';

    private const SITE_LAYOUT = 'site/layouts/_status_layout.html.twig';

    private const PLAIN_LAYOUT = 'site/layouts/_plain_layout.html.twig';

    private const DOMAIN = 'errors';

    private const RETRYABLE = [408, 429];

    public function __construct(
        private ViewManagerInterface $views,
        private TranslationManagerInterface $translator,
        private ExceptionTranslator $exceptions,
    ) {
    }

    public function status(Throwable $exception): int
    {
        $status = $exception instanceof ExceptionInterface ? $exception->getStatusCode() : 500;

        return $status >= 400 && $status <= 599 ? $status : 500;
    }

    public function respond(Throwable $exception, Request $request): Response
    {
        $status = $this->status($exception);
        $headers = ['Cache-Control' => 'no-store'];

        if ($exception instanceof ExceptionInterface) {
            $headers = [...$headers, ...$exception->getHeaders()];
        }

        $key = $this->key($exception, $status);
        $message = $this->message($exception, $status, $key);

        if ($request->isXmlHttpRequest() || $request->wantsJson() || $request->isJson()) {
            return new JsonResponse(['error' => $message], $status, $headers);
        }

        return new Response($this->render([
            'status' => $status,
            'title' => $this->text($key . '.title'),
            'message' => $message,
            'retry' => $request->getMethod() === 'GET' && ($status >= 500 || in_array($status, self::RETRYABLE, true)),
            'administration' => str_starts_with($request->getPath(), '/admin'),
        ]), $status, $headers);
    }

    private function render(array $parameters): string
    {
        try {
            return $this->views->render(self::TEMPLATE, [...$parameters, 'layout' => self::SITE_LAYOUT, 'plain' => false]);
        } catch (Throwable) {
            return $this->views->render(self::TEMPLATE, [...$parameters, 'layout' => self::PLAIN_LAYOUT, 'plain' => true]);
        }
    }

    private function key(Throwable $exception, int $status): string
    {
        if ($exception instanceof InvalidCsrfTokenException || $exception instanceof SecurityCsrfTokenException) {
            return 'expired';
        }

        if (in_array($status, self::STATUSES, true)) {
            return 'status_' . $status;
        }

        return $status >= 500 ? 'server' : 'client';
    }

    private function message(Throwable $exception, int $status, string $key): string
    {
        if ($status < 500 && $exception instanceof TranslatableExceptionInterface) {
            return $this->exceptions->translate($exception);
        }

        return $this->text($key . '.message');
    }

    private function text(string $key): string
    {
        return $this->translator->translate($key, [], self::DOMAIN);
    }
}
