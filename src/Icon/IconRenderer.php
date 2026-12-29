<?php

declare(strict_types=1);

namespace App\Icon;

use App\Icon\Builder\CustomIconBuilder;
use App\Icon\Builder\IconBuilderInterface;
use App\Icon\Builder\InstalledIconBuilder;
use App\Icon\Enum\Icon;
use App\Repository\WebsiteIconPackItemRepository;
use Throwable;

class IconRenderer
{
    private const SVG_PREFIX = '<svg';

    private const FALLBACK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-dasharray="3 4" opacity="0.5"><rect x="4" y="4" width="16" height="16" rx="4"/></svg>';

    private array $builders = [];

    public function __construct(
        private CustomIconBuilder $custom,
        private WebsiteIconPackItemRepository $items,
        private IconCache $cache,
    ) {
        $this->builders[$custom->pack()] = $custom;
    }

    public function render(Icon|string|null $icon, array $attributes = []): string
    {
        $icon = $icon instanceof Icon ? $icon->value : trim((string) $icon);

        if ($icon === '') {
            return '';
        }

        if (str_starts_with($icon, self::SVG_PREFIX)) {
            return $this->custom->markup($icon, $attributes);
        }

        $reference = IconReference::parse($icon);

        return ($reference === null ? null : $this->build($reference, $attributes))
            ?? $this->custom->markup(self::FALLBACK, $attributes);
    }

    public function builder(string $pack): IconBuilderInterface
    {
        return $this->builders[$pack] ??= new InstalledIconBuilder($pack, $this->items, $this->cache);
    }

    private function build(IconReference $reference, array $attributes): ?string
    {
        try {
            return $this->builder($reference->pack)->build($reference->name, $attributes);
        } catch (Throwable) {
            return null;
        }
    }
}
