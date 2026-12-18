<?php

declare(strict_types=1);

namespace App\Shared\Translation;

use App\Helper\NumberHelper;
use NeoPHP\Package\Translation\Formatter\MessageFormatter;

class CompactMessageFormatter extends MessageFormatter
{
    protected function render(array $nodes, array $values, string $locale, int|float|null $hash): string
    {
        $output = '';

        foreach ($nodes as $node) {
            if (is_string($node)) {
                $output .= $node;
                continue;
            }

            $output .= match ($node['type']) {
                'hash' => $hash === null ? '#' : NumberHelper::compact($hash, $locale),
                'argument' => array_key_exists($node['name'], $values) ? self::stringify($values[$node['name']]) : $node['raw'],
                'number' => array_key_exists($node['name'], $values)
                    ? (is_numeric($values[$node['name']]) ? NumberHelper::compact($values[$node['name']], $locale) : self::stringify($values[$node['name']]))
                    : $node['raw'],
                'plural' => $this->renderPlural($node, $values, $locale),
                'select' => $this->renderSelect($node, $values, $locale, $hash),
                default => '',
            };
        }

        return $output;
    }
}
