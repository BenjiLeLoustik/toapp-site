<?php

declare(strict_types=1);

namespace App\Website\Helper\View;

use App\Website\WebsiteContext;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class WebsiteViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private WebsiteContext $website,
    ) {
    }

    public function getName(): string
    {
        return 'website';
    }

    public function __invoke(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->website : $this->website->get($key, $default);
    }
}