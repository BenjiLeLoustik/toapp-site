<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Helper\StringHelper;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class InitialsViewHelper implements ViewFilterInterface
{
    public function getName(): string
    {
        return 'initials';
    }

    public function __invoke(?string $name, int $max = 2): string
    {
        return StringHelper::initials($name, $max);
    }
}