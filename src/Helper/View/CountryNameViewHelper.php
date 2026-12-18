<?php

namespace App\Helper\View;

use App\Helper\GeoHelper;
use App\Service\FormatContext;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class CountryNameViewHelper implements ViewFilterInterface
{
    public function __construct(
        private FormatContext $context,
    ) {
    }

    public function getName(): string
    {
        return 'country_name';
    }

    public function __invoke(?string $code, ?string $locale = null): string
    {
        return $code === null || $code === '' ? '' : GeoHelper::countryName($code, $locale ?? $this->context->locale());
    }
}