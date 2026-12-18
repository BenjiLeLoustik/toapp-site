<?php

namespace App\Helper\View;

use App\Helper\StringHelper;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class ExcerptViewHelper implements ViewFilterInterface
{
    public function getName(): string
    {
        return 'excerpt';
    }

    public function __invoke(?string $html, int $length = 160, string $suffix = '...'): string
    {
        return StringHelper::excerpt($html, $length, $suffix);
    }
}