<?php

namespace App\Helper\View;

use App\Helper\StringHelper;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class TruncateViewHelper implements ViewFilterInterface
{
    public function getName(): string
    {
        return 'truncate';
    }

    public function __invoke(
        ?string $value,
        int $length = 100,
        string $suffix = '...',
        bool $preserveWords = true
    ): string {
        return StringHelper::truncate($value, $length, $suffix, $preserveWords);
    }
}