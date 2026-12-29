<?php

declare(strict_types=1);

namespace App\Icon;

use App\Icon\Builder\BrandIconBuilder;
use App\Icon\Builder\FlatIconBuilder;
use App\Icon\Builder\IconBuilderInterface;
use App\Icon\Builder\InstalledIconBuilder;
use App\Icon\Builder\LucideIconBuilder;
use App\Icon\Builder\SvgIconBuilder;
use App\Icon\Enum\Icon;
use App\Repository\WebsiteIconPackItemRepository;

class IconRenderer
{
    private const SVG_PREFIX = '<svg';

    private array $builders = [];

    public function __construct(
        private LucideIconBuilder $lucide,
        private SvgIconBuilder $svg,
        private WebsiteIconPackItemRepository $items,
        BrandIconBuilder $brand,
        FlatIconBuilder $flaticon,
    ) {
        foreach ([$lucide, $brand, $flaticon, $svg] as $builder) {
            $this->builders[$builder->pack()] = $builder;
        }
    }

    public function render(Icon|string|null $icon, array $attributes = []): string
    {
        $icon = $icon instanceof Icon ? $icon->value : trim((string) $icon);

        if ($icon === '') {
            return '';
        }

        if (str_starts_with($icon, self::SVG_PREFIX)) {
            return $this->svg->markup($icon, $attributes);
        }

        $reference = IconReference::parse($icon);

        return ($reference === null ? null : $this->builder($reference->pack)->build($reference->name, $attributes))
            ?? $this->lucide->build(Icon::CircleHelp->value, $attributes);
    }

    public function builder(string $pack): IconBuilderInterface
    {
        return $this->builders[$pack] ??= new InstalledIconBuilder($pack, $this->items);
    }
}
