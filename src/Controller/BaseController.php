<?php

declare(strict_types=1);

namespace App\Controller;

use App\Website\WebsiteContext;
use NeoPHP\Component\Controller\Contract\AbstractController;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Response\Response;

abstract class BaseController extends AbstractController
{
    public const SLUG_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    protected const TEMPLATE_DIRECTORY = 'site';

    protected const PAGE_DIRECTORY = 'pages';

    protected function createForm(string $type, mixed $data = null, array $options = []): FormInterface
    {
        return parent::createForm($type, $data, $options + ['label' => false]);
    }

    protected function website(): WebsiteContext
    {
        return $this->get(WebsiteContext::class);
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
}