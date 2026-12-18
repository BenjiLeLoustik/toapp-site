<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Helper\DateHelper;
use App\Service\FormatContext;
use DateTimeInterface;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class DateRangeViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private FormatContext $context,
    ) {
    }

    public function getName(): string
    {
        return 'date_range';
    }

    public function __invoke(
        DateTimeInterface|string|int|null $start,
        DateTimeInterface|string|int|null $end = null,
        bool $withTime = true,
        ?string $locale = null,
        ?string $timezone = null,
    ): string {
        return DateHelper::range(
            $start,
            $end,
            $locale ?? $this->context->locale(),
            $timezone ?? $this->context->timezone(),
            $withTime,
        );
    }
}