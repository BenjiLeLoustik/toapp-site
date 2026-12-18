<?php

namespace App\Controller;

use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\Website\Period\Enum\Period;
use Closure;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Translation\Exception\TranslationException;

class AjaxController extends BaseController
{
    public const CSRF_ID = 'ajax';

    private const HOME_ROUTE = 'home_index';

    #[Route('/locale', name: 'locale_update', methods: ['POST'])]
    #[Csrf(self::CSRF_ID)]
    public function updateLocale(Request $request): Response
    {
        return $this->respond($request, function () use ($request): array {
            $code = trim($request->request->getString('locale'));

            if ($code === '') {
                throw new BadRequestException('locale.not_available', [
                    'locale' => $code
                ]);
            }

            try {
                $locale = $this->switchLocale($code);
            } catch (TranslationException $exception) {
                throw new BadRequestException('locale.not_available', [
                    'locale' => $code
                ], $exception);
            }

            return [
                'locale' => $locale,
            ];
        });
    }

    #[Route('/period', name: 'period_update', methods: ['POST'])]
    #[Csrf(self::CSRF_ID)]
    public function updatePeriod(Request $request): Response
    {
        return $this->respond($request, function () use ($request): array {
            $period = $this->website()->period();
            $mode = trim($request->request->getString('period'));

            if (!in_array($mode, $period->modes(), true)) {
                throw new BadRequestException('period.not_available', [
                    'period' => $mode
                ]);
            }

            $period->choose(Period::tryFrom($mode));

            return [
                'period' => $mode,
            ];
        });
    }

    private function respond(Request $request, Closure $action): Response
    {
        try {
            if ($request->headers->get('X-Requested-With') !== 'XMLHttpRequest') {
                throw new BadRequestException('ajax.required');
            }

            return $this->json([
                ...$action(),
                'redirect' => $this->backUrl($request),
            ]);
        } catch (AppException $exception) {
            return $this->json([
                'error' => $this->get(ExceptionTranslator::class)->translate($exception)
            ], $exception->getStatusCode());
        }
    }

    private function backUrl(Request $request): string
    {
        $home = $this->generateUrl(self::HOME_ROUTE);
        $referer = (string) $request->headers->get('Referer', '');

        if ($referer === '' || parse_url($referer, PHP_URL_HOST) !== $request->getHost()) {
            return $home;
        }

        $path = (string) parse_url($referer, PHP_URL_PATH);
        $query = parse_url($referer, PHP_URL_QUERY);

        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $home;
        }

        return $path . (is_string($query) && $query !== '' ? '?' . $query : '');
    }
}