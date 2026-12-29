<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Entity\WebsiteIcon;
use App\Icon\Enum\IconPack;
use App\Icon\IconLibrary;

abstract class AbstractStoredIconBuilder extends AbstractSvgIconBuilder
{
    public function __construct(
        private IconLibrary $library,
    ) {
    }

    abstract protected function source(): IconPack;

    public function pack(): string
    {
        return $this->source()->value;
    }

    public function build(string $name, array $attributes = []): ?string
    {
        $icon = $this->library->find($this->source(), $name);

        return $icon === null ? null : $this->markup($icon->getSvg(), $attributes);
    }

    public function search(array $words, int $limit): array
    {
        return $this->filter(array_map(
            fn (WebsiteIcon $icon): array => $this->entry($icon->getSlug(), $icon->getName(), $icon->getSvg()),
            $this->library->all($this->source()),
        ), $words, $limit);
    }
}
