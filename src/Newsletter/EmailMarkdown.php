<?php

declare(strict_types=1);

namespace App\Newsletter;

use DOMDocument;
use DOMElement;
use DOMXPath;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Markdown\MarkdownManagerInterface;

class EmailMarkdown
{
    private const ROOT = 'content';

    private const HEADING = 'font-family:\'Bricolage Grotesque\',Inter,Arial,Helvetica,sans-serif;font-weight:700;line-height:1.3;color:#171717;';

    private const STYLES = [
        'h1' => self::HEADING . 'margin:0 0 16px;font-size:26px;',
        'h2' => self::HEADING . 'margin:32px 0 12px;font-size:21px;',
        'h3' => self::HEADING . 'margin:24px 0 8px;font-size:17px;',
        'h4' => self::HEADING . 'margin:24px 0 8px;font-size:15px;',
        'p' => 'margin:0 0 16px;',
        'ul' => 'margin:0 0 16px;padding:0 0 0 22px;',
        'ol' => 'margin:0 0 16px;padding:0 0 0 22px;',
        'li' => 'margin:0 0 6px;',
        'a' => 'color:#4f46e5;font-weight:600;text-decoration:underline;',
        'strong' => 'color:#171717;font-weight:700;',
        'img' => 'display:block;max-width:100%;height:auto;margin:0 auto;border:0;border-radius:16px;',
        'blockquote' => 'margin:0 0 16px;padding:4px 0 4px 16px;border-left:3px solid #4f46e5;color:#525252;',
        'hr' => 'margin:28px 0;border:0;border-top:1px solid #e5e5e5;',
        'pre' => 'margin:0 0 16px;padding:16px;background-color:#f5f5f5;border-radius:12px;font-size:13px;white-space:pre-wrap;',
        'code' => 'font-family:Consolas,Menlo,monospace;font-size:13px;',
        'table' => 'width:100%;margin:0 0 16px;border-collapse:collapse;',
        'th' => 'padding:8px;border-bottom:1px solid #e5e5e5;text-align:left;color:#171717;',
        'td' => 'padding:8px;border-bottom:1px solid #e5e5e5;',
    ];

    public function __construct(
        private MarkdownManagerInterface $markdown,
        private RoutingManagerInterface $routing,
    ) {
    }

    public function render(string $content): string
    {
        $document = new DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="' . self::ROOT . '">' . $this->markdown->toSafeHtml($content) . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        $root = $document->getElementById(self::ROOT);

        if ($root === null) {
            return '';
        }

        foreach ((new DOMXPath($document))->query('.//*', $root) ?: [] as $element) {
            if ($element instanceof DOMElement) {
                $this->style($element);
            }
        }

        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $document->saveHTML($child);
        }

        return $html;
    }

    private function style(DOMElement $element): void
    {
        foreach (['class', 'id'] as $attribute) {
            $element->removeAttribute($attribute);
        }

        if (isset(self::STYLES[$element->tagName])) {
            $element->setAttribute('style', self::STYLES[$element->tagName]);
        }

        foreach (['href', 'src'] as $attribute) {
            $value = $element->getAttribute($attribute);

            if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
                $element->setAttribute($attribute, rtrim($this->routing->generate('home_index', [], true), '/') . $value);
            }
        }
    }
}
