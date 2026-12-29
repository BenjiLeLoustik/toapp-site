<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Entity\WebsiteIcon;
use App\Icon\IconLibrary;

abstract class AbstractStoredIconBuilder extends AbstractSvgIconBuilder
{
    public function __construct(
        private IconLibrary $library,
    ) {
    }

    public function build(string $name, array $attributes = []): ?string
    {
        $icon = $this->library->find($this->pack(), $name);

        return $icon === null ? null : $this->markup($icon->getSvg(), $attributes);
    }

    public function catalog(): array
    {
        return array_map(
            fn (WebsiteIcon $icon): array => $this->entry($icon->getSlug(), $icon->getName(), $icon->getSvg()),
            $this->library->all($this->pack()),
        );
    }
}
