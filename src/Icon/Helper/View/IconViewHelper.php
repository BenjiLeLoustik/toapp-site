<?php

declare(strict_types=1);

namespace App\Icon\Helper\View;

use App\Icon\Enum\Icon;
use App\Icon\IconRenderer;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use Twig\Markup;

class IconViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private IconRenderer $icons,
    ) {
    }

    public function getName(): string
    {
        return 'icon';
    }

    public function __invoke(Icon|string|null $icon, array $attributes = []): Markup
    {
        return new Markup($this->icons->render($icon, $attributes), 'UTF-8');
    }
}
