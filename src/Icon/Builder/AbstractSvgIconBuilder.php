<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Helper\StringHelper;
use App\Icon\HtmlAttributes;
use App\Icon\IconReference;

abstract class AbstractSvgIconBuilder implements IconBuilderInterface
{
    private const OPENING = '<svg';

    private const SIZE = 24;

    private const CLASS_NAME = 'lucide';

    public function markup(string $svg, array $attributes = [], string $name = ''): string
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
        $attributes['class'] = trim(self::CLASS_NAME . ($name === '' ? '' : ' ' . self::CLASS_NAME . '-' . $name) . ' ' . ($attributes['class'] ?? ''));

        return self::OPENING . HtmlAttributes::render($attributes) . substr($svg, strlen(self::OPENING));
    }

    protected function filter(array $entries, array $words, int $limit): array
    {
        $entries = array_values(array_filter($entries, static function (array $entry) use ($words): bool {
            $text = StringHelper::slug($entry['label']) . ' ' . $entry['value'];

            foreach ($words as $terms) {
                if (array_filter($terms, static fn (string $term): bool => str_contains($text, $term)) === []) {
                    return false;
                }
            }

            return true;
        }));

        return ['total' => count($entries), 'icons' => array_slice($entries, 0, $limit)];
    }

    protected function entry(string $name, string $label, string $svg): array
    {
        return [
            'value' => IconReference::format($this->pack(), $name),
            'label' => $label,
            'svg' => $this->markup($svg, [], $name),
        ];
    }
}
