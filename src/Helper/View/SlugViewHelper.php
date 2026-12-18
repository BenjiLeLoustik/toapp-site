<?php

namespace App\Helper\View;

use App\Helper\StringHelper;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class SlugViewHelper implements ViewFilterInterface
{
    public function getName(): string
    {
        return 'slug';
    }

    public function __invoke(?string $value, string $separator = '-'): string
    {
        return StringHelper::slug($value, $separator);
    }
}