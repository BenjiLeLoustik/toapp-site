<?php

declare(strict_types=1);

namespace App\Icon;

use DOMDocument;
use DOMElement;

class SvgSanitizer
{
    private const SHAPES = ['path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon'];

    private const GEOMETRY = ['d', 'points', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'transform'];

    private const STYLES = [
        'fill-rule', 'clip-rule', 'opacity', 'fill-opacity', 'stroke-opacity', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
    ];

    private const PAINTS = ['fill', 'stroke'];

    private const INHERITED = [
        'fill', 'stroke', 'fill-rule', 'clip-rule', 'fill-opacity', 'stroke-opacity', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
    ];

    private const VALUE_PATTERN = '/^[\w\s.,+\-()%]+$/';

    private const PAINT_PATTERN = '/^(?:#[0-9a-f]{3,8}|rgba?\([\d.,\s%]+\)|[a-z]+)$/i';

    private const NUMBERS_PATTERN = '/^[\d.\s,\-]+$/';

    private const RULE_PATTERN = '/([^{}]+)\{([^{}]*)\}/';

    private const CURRENT_COLOR = 'currentColor';

    private const NO_PAINT = 'none';

    private const DEFAULT_VIEW_BOX = '0 0 24 24';

    private const MAX_DEPTH = 20;

    private array $rules = [];

    public function sanitize(string $source, bool $colored = false): ?string
    {
        $root = $this->parse($source);

        if ($root === null) {
            return null;
        }

        $this->rules = $this->rules($root);
        $shared = $this->shared($root, $colored);
        $content = $this->children($root, $colored, 0);

        if ($content === '') {
            return null;
        }

        $styles = [...$this->styles($root, $colored), ...$shared];

        return sprintf('<svg%s>%s</svg>', HtmlAttributes::render([
            'viewBox' => $this->viewBox($root),
            'fill' => self::CURRENT_COLOR,
            ...$styles,
        ]), $content);
    }

    private function shared(DOMElement $root, bool $colored): array
    {
        $shared = null;

        foreach ($root->childNodes as $node) {
            if ($node instanceof DOMElement && ($node->localName === 'g' || in_array($node->localName, self::SHAPES, true))) {
                $styles = array_intersect_key($this->styles($node, $colored), array_flip(self::INHERITED));
                $shared = $shared === null ? $styles : array_intersect_assoc($shared, $styles);
            }
        }

        foreach ($root->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $this->strip($node, array_keys($shared ?? []));
            }
        }

        return $shared ?? [];
    }

    private function strip(DOMElement $element, array $names): void
    {
        foreach ($names as $name) {
            $element->removeAttribute($name);
        }
    }

    private function parse(string $source): ?DOMElement
    {
        $source = (string) preg_replace(['/<\?xml.*?\?>/s', '/<!DOCTYPE[^>\[]*(?:\[.*?\])?[^>]*>/is'], '', $source);
        $start = stripos($source, '<svg');

        if ($start === false) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $loaded = $document->loadXML(trim(substr($source, $start)), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $loaded ? $document->documentElement : null;

        return $root !== null && strtolower($root->localName) === 'svg' ? $root : null;
    }

    private function children(DOMElement $parent, bool $colored, int $depth): string
    {
        $html = '';

        if ($depth > self::MAX_DEPTH) {
            return $html;
        }

        foreach ($parent->childNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }

            $name = $node->localName;

            if ($name === 'g') {
                $content = $this->children($node, $colored, $depth + 1);
                $html .= $content === '' ? '' : sprintf('<g%s>%s</g>', $this->attributes($node, $colored), $content);
            } elseif (in_array($name, self::SHAPES, true)) {
                $html .= sprintf('<%s%s/>', $name, $this->attributes($node, $colored));
            }
        }

        return $html;
    }

    private function attributes(DOMElement $element, bool $colored): string
    {
        $attributes = [];

        foreach (self::GEOMETRY as $name) {
            $value = trim((string) preg_replace('/\s+/', ' ', $element->getAttribute($name)));

            if ($value !== '' && preg_match(self::VALUE_PATTERN, $value) === 1) {
                $attributes[$name] = $value;
            }
        }

        return HtmlAttributes::render([...$attributes, ...$this->styles($element, $colored)]);
    }

    private function styles(DOMElement $element, bool $colored): array
    {
        $values = [];

        foreach ([...self::PAINTS, ...self::STYLES] as $name) {
            if ($element->hasAttribute($name)) {
                $values[$name] = trim($element->getAttribute($name));
            }
        }

        foreach (preg_split('/\s+/', $element->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $class) {
            $values = [...$values, ...($this->rules[$class] ?? [])];
        }

        $values = [...$values, ...$this->declarations($element->getAttribute('style'))];
        $styles = [];

        foreach ($values as $name => $value) {
            $paint = in_array($name, self::PAINTS, true);

            if (preg_match($paint ? self::PAINT_PATTERN : self::VALUE_PATTERN, $value) !== 1) {
                continue;
            }

            $styles[$name] = $paint && !$colored && strtolower($value) !== self::NO_PAINT ? self::CURRENT_COLOR : $value;
        }

        return $styles;
    }

    private function rules(DOMElement $root): array
    {
        $rules = [];

        foreach ($root->getElementsByTagName('style') as $style) {
            preg_match_all(self::RULE_PATTERN, $style->textContent, $matches, PREG_SET_ORDER);

            foreach ($matches as [, $selectors, $body]) {
                foreach (explode(',', $selectors) as $selector) {
                    $selector = trim($selector);

                    if (str_starts_with($selector, '.')) {
                        $class = substr($selector, 1);
                        $rules[$class] = [...($rules[$class] ?? []), ...$this->declarations($body)];
                    }
                }
            }
        }

        return $rules;
    }

    private function declarations(string $style): array
    {
        $values = [];

        foreach (explode(';', $style) as $declaration) {
            [$name, $value] = array_map(trim(...), explode(':', $declaration, 2) + ['', '']);

            if (in_array($name, self::PAINTS, true) || in_array($name, self::STYLES, true)) {
                $values[$name] = $value;
            }
        }

        return $values;
    }

    private function viewBox(DOMElement $root): string
    {
        $viewBox = trim((string) preg_replace('/[\s,]+/', ' ', $root->getAttribute('viewBox')));

        if ($viewBox !== '' && preg_match(self::NUMBERS_PATTERN, $viewBox) === 1) {
            return $viewBox;
        }

        $width = (float) $root->getAttribute('width');
        $height = (float) $root->getAttribute('height');

        return $width > 0 && $height > 0 ? sprintf('0 0 %s %s', $width, $height) : self::DEFAULT_VIEW_BOX;
    }
}
