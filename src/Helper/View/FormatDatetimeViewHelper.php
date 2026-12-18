<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Service\FormatContext;
use DateTimeInterface;
use NeoPHP\Component\View\Contract\ViewFilterInterface;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class FormatDatetimeViewHelper implements ViewFilterInterface, ViewFunctionInterface
{
    public function __construct(
        private FormatContext $context,
    ) {
    }

    public function getName(): string
    {
        return 'format_datetime';
    }

    public function __invoke(
        DateTimeInterface|string|int|null $date,
        ?string $dateStyle = null,
        ?string $timeStyle = null,
        ?string $pattern = null,
        ?string $locale = null,
        ?string $timezone = null,
    ): string {
        return $this->context->format($date, $dateStyle, $timeStyle, $pattern, $locale, $timezone);
    }
}