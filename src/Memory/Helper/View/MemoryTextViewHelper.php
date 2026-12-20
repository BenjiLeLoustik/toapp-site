<?php

declare(strict_types=1);

namespace App\Memory\Helper\View;

use App\Memory\MemoryText;
use NeoPHP\Component\View\Contract\ViewFilterInterface;
use NeoPHP\Component\View\Contract\ViewSafeHtmlInterface;

class MemoryTextViewHelper implements ViewFilterInterface, ViewSafeHtmlInterface
{
    public function __construct(
        private MemoryText $text,
    ) {
    }

    public function getName(): string
    {
        return 'memory_text';
    }

    public function __invoke(?string $text): string
    {
        return $this->text->render($text);
    }
}
