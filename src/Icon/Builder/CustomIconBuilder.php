<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Entity\WebsiteIcon;
use App\Icon\Enum\IconPack;
use App\Icon\IconLibrary;

class CustomIconBuilder extends AbstractSvgIconBuilder
{
    public function __construct(
        private IconLibrary $library,
    ) {
    }

    public function pack(): string
    {
        return IconPack::Custom->value;
    }

    public function build(string $name, array $attributes = []): ?string
    {
        $icon = $this->library->find($name);

        return $icon === null ? null : $this->markup($icon->getSvg(), $attributes, $name);
    }

    public function search(array $words, int $limit): array
    {
        return $this->filter(array_map(
            fn (WebsiteIcon $icon): array => $this->entry($icon->getSlug(), $icon->getName(), $icon->getSvg()),
            $this->library->all(),
        ), $words, $limit);
    }
}
