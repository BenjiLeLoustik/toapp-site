<?php

namespace App\Helper\View;

use App\Helper\GeoHelper;
use App\Service\FormatContext;
use App\Shared\Enum\DistanceUnit;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class DistanceViewHelper implements ViewFilterInterface
{
    public function __construct(
        private FormatContext $context,
    ) {
    }

    public function getName(): string
    {
        return 'distance';
    }

    public function __invoke(
        int|float|null $kilometers,
        DistanceUnit|string|null $unit = null,
        ?string $locale = null,
        bool $rounded = false
    ): string {
        if ($kilometers === null) {
            return '';
        }

        $unit = is_string($unit) ? DistanceUnit::tryFrom($unit) : $unit;

        return GeoHelper::formatDistance(
            (float) $kilometers,
            $unit ?? $this->context->distanceUnit(),
            $locale ?? $this->context->locale(),
            $rounded,
        );
    }
}