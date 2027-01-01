<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Markdown\ArticleRenderer;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/markdown', name: 'markdown_')]
class MarkdownController extends AdminBaseController
{
    private const PREVIEW_MAX_LENGTH = 50000;

    #[Route('/preview', name: 'preview', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function preview(Request $request): Response
    {
        $content = mb_substr($request->request->getString('content'), 0, self::PREVIEW_MAX_LENGTH);

        return $this->json([
            'html' => $this->get(ArticleRenderer::class)->render($content),
        ]);
    }
}
