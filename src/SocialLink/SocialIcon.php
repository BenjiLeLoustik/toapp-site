<?php

declare(strict_types=1);

namespace App\SocialLink;

class SocialIcon
{
    public const PATTERN = '/^\s*(?:[a-z0-9]+(?:-[a-z0-9]+)*|<(?:\?xml|svg)\b.*<\/svg>)\s*$/s';

    private const VIEW_BOX_PATTERN = '/<svg\b[^>]*\bviewBox\s*=\s*["\']([\d.,\s-]+)["\']/i';

    private const PATH_PATTERN = '/<path\b[^>]*>/i';

    private const DATA_PATTERN = '/\sd\s*=\s*["\']([MmZzLlHhVvCcSsQqTtAaEe\d.,\s+-]+)["\']/';

    private const EVEN_ODD_PATTERN = '/fill-rule\s*=\s*["\']evenodd["\']/i';

    private const DEFAULT_VIEW_BOX = '0 0 24 24';

    public static function normalize(string $icon): ?string
    {
        $icon = trim($icon);

        if (!str_starts_with($icon, '<')) {
            return $icon;
        }

        preg_match_all(self::PATH_PATTERN, $icon, $elements);
        $paths = '';

        foreach ($elements[0] as $element) {
            if (preg_match(self::DATA_PATTERN, $element, $data) === 1) {
                $rule = preg_match(self::EVEN_ODD_PATTERN, $element) === 1 ? ' fill-rule="evenodd"' : '';
                $paths .= sprintf('<path d="%s"%s/>', trim((string) preg_replace('/\s+/', ' ', $data[1])), $rule);
            }
        }

        if ($paths === '') {
            return null;
        }

        $viewBox = preg_match(self::VIEW_BOX_PATTERN, $icon, $match) === 1
            ? trim((string) preg_replace('/[\s,]+/', ' ', $match[1]))
            : self::DEFAULT_VIEW_BOX;

        return sprintf('<svg viewBox="%s">%s</svg>', $viewBox, $paths);
    }
}
