<?php

declare(strict_types=1);

namespace App\Icon;

class HtmlAttributes
{
    public static function render(array $attributes): string
    {
        $html = '';

        foreach ($attributes as $name => $value) {
            if ($value !== null && $value !== false) {
                $html .= sprintf(' %s="%s"', $name, htmlspecialchars($value === true ? '' : (string) $value, ENT_QUOTES | ENT_SUBSTITUTE));
            }
        }

        return $html;
    }
}
