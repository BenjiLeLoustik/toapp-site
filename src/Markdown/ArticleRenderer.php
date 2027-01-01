<?php

declare(strict_types=1);

namespace App\Markdown;

use NeoPHP\Package\Markdown\MarkdownManagerInterface;

class ArticleRenderer
{
    private const TABLE_PATTERN = '#<table>.*?</table>#s';

    private const HEADER_PATTERN = '#<th\b[^>]*>(.*?)</th>#s';

    private const ROW_PATTERN = '#<tr>.*?</tr>#s';

    private const CELL_PATTERN = '#<td\b#';

    public function __construct(
        private MarkdownManagerInterface $markdown,
    ) {
    }

    public function render(string $content): string
    {
        $html = $this->markdown->toSafeHtml($content);

        return preg_replace_callback(
            self::TABLE_PATTERN,
            fn (array $match): string => $this->table($match[0]),
            $html,
        ) ?? $html;
    }

    private function table(string $table): string
    {
        preg_match_all(self::HEADER_PATTERN, $table, $headers);

        $labels = array_map($this->label(...), $headers[1]);
        $labelled = preg_replace_callback(
            self::ROW_PATTERN,
            fn (array $match): string => $this->row($match[0], $labels),
            $table,
        ) ?? $table;

        return '<div class="article-table">' . $labelled . '</div>';
    }

    private function row(string $row, array $labels): string
    {
        $column = 0;

        return preg_replace_callback(
            self::CELL_PATTERN,
            static function () use ($labels, &$column): string {
                $label = $labels[$column++] ?? '';

                return $label === '' ? '<td' : '<td data-label="' . $label . '"';
            },
            $row,
        ) ?? $row;
    }

    private function label(string $header): string
    {
        return htmlspecialchars(trim(strip_tags($header)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }
}
