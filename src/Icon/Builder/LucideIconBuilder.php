<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Icon\Enum\IconPack;
use App\Icon\HtmlAttributes;

class LucideIconBuilder implements IconBuilderInterface
{
    public function pack(): IconPack
    {
        return IconPack::Lucide;
    }

    public function build(string $name, array $attributes = []): string
    {
        return sprintf('<i%s></i>', HtmlAttributes::render(['data-lucide' => $name, ...$attributes]));
    }

    public function catalog(): array
    {
        return [];
    }
}
