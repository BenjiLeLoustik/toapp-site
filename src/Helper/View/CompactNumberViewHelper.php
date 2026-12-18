<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Helper\NumberHelper;
use App\Service\FormatContext;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class CompactNumberViewHelper implements ViewFilterInterface
{
    public function __construct(private FormatContext $context)
    {
    }

    public function getName(): string
    {
        return 'compact';
    }

    public function __invoke(mixed $value): mixed
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            return $value;
        }

        return NumberHelper::compact($value, $this->context->locale());
    }
}
