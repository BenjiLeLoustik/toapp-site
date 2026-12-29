<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Icon\HtmlAttributes;

abstract class AbstractSvgIconBuilder implements IconBuilderInterface
{
    private const OPENING = '<svg';

    private const SIZE = 24;

    private const CLASS_NAME = 'lucide';

    public function markup(string $svg, array $attributes = []): string
    {
        $end = (int) strpos($svg, '>');
        $defaults = [
            'width' => self::SIZE,
            'height' => self::SIZE,
            'focusable' => 'false',
            'aria-hidden' => 'true',
        ];

        if (!str_contains(substr($svg, 0, $end), ' fill=')) {
            $defaults['fill'] = 'currentColor';
        }

        $attributes = [...$defaults, ...$attributes];
        $attributes['class'] = trim(self::CLASS_NAME . ' ' . ($attributes['class'] ?? ''));

        return self::OPENING . HtmlAttributes::render($attributes) . substr($svg, strlen(self::OPENING));
    }

    protected function entry(string $name, string $label, string $svg): array
    {
        return [
            'name' => $name,
            'label' => $label,
            'svg' => $this->markup($svg),
        ];
    }
}
