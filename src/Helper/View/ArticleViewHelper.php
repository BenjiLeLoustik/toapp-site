<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Markdown\ArticleRenderer;
use NeoPHP\Component\View\Contract\ViewFilterInterface;
use NeoPHP\Component\View\Contract\ViewSafeHtmlInterface;

class ArticleViewHelper implements ViewFilterInterface, ViewSafeHtmlInterface
{
    public function __construct(
        private ArticleRenderer $articles,
    ) {
    }

    public function getName(): string
    {
        return 'article';
    }

    public function __invoke(?string $content): string
    {
        return $this->articles->render((string) $content);
    }
}
