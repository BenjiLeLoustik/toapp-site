<?php

declare(strict_types=1);

namespace App\Controller;

use App\Activity\ActivityTracker;
use App\Shared\Exception\AppException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Pagination\Paginator;
use App\Shared\Translation\ContentLocales;
use App\Shared\Translation\ExceptionTranslator;
use App\Website\WebsiteContext;
use Closure;
use NeoPHP\Component\Controller\Contract\AbstractController;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;

class AdminBaseController extends AbstractController
{
    public const ID_PATTERN = '\d+';

    public const LOCALE_PATTERN = '[A-Za-z]{2,3}(?:_[A-Za-z0-9]+)*';

    protected const CSRF_ID = 'admin_action';

    protected const TEMPLATE_DIRECTORY = 'admin';

    protected const PAGE_DIRECTORY = 'pages';

    protected function createForm(string $type, mixed $data = null, array $options = []): FormInterface
    {
        return parent::createForm($type, $data, $options + ['label' => false]);
    }

    protected function website(): WebsiteContext
    {
        return $this->get(WebsiteContext::class);
    }

    protected function locales(): ContentLocales
    {
        return $this->get(ContentLocales::class);
    }

    protected function renderPage(
        string $template,
        array $parameters = [],
        int $status = 200,
        array $headers = []
    ): Response {
        $template = sprintf('%s/%s/%s', static::TEMPLATE_DIRECTORY, static::PAGE_DIRECTORY, $template);

        return $this->render($template, $parameters, $status, $headers);
    }

    protected function pageNumber(Request $request): int
    {
        return max(1, (int) $request->query->getString('page', '1'));
    }

    protected function pageSize(Request $request): int
    {
        return Paginator::size($request);
    }

    protected function submit(FormInterface $form, Request $request, Closure $save): bool
    {
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return false;
        }

        try {
            $errors = $save($form->getData(), $form) ?? [];
        } catch (AppException $exception) {
            $form->addError(new FormError($this->errorMessage($exception)));

            return false;
        }

        foreach ($errors as $field => $message) {
            array_reduce(explode('.', $field), static fn (FormInterface $target, string $name): FormInterface => $target->get($name), $form)->addError(new FormError($message));
        }

        return $errors === [];
    }

    protected function perform(
        Request $request,
        string $success,
        Closure $action,
        string $route,
        array $parameters = [],
    ): Response {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute($route, $parameters);
        }

        try {
            $action();
            $this->addFlash('success', $success);
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));
        }

        return $this->redirectToRoute($route, $parameters);
    }

    protected function download(Request $request, Closure $export, string $route): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute($route);
        }

        $this->get(ActivityTracker::class)->note();

        return $export();
    }

    protected function reorder(Request $request, string $repository, array $criteria = []): Response
    {
        $ids = $request->request->all()['ids'] ?? null;

        if (!is_array($ids) || $ids === []) {
            return $this->json(['error' => $this->errorMessage(null)], 400);
        }

        $this->get(PositionSorter::class)->sort($this->get($repository), $ids, $criteria);

        return $this->json(['saved' => true]);
    }

    protected function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
