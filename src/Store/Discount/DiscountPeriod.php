<?php

declare(strict_types=1);

namespace App\Store\Discount;

use App\Service\FormatContext;
use DateTimeImmutable;
use DateTimeInterface;

class DiscountPeriod
{
    private const DAY_END = [23, 59];

    public function __construct(
        private FormatContext $format,
    ) {
    }

    public function start(mixed $date): ?DateTimeImmutable
    {
        return $date instanceof DateTimeInterface ? $this->format->toStorage(DateTimeImmutable::createFromInterface($date)->setTime(0, 0)) : null;
    }

    public function end(mixed $date): ?DateTimeImmutable
    {
        return $date instanceof DateTimeInterface ? $this->format->toStorage(DateTimeImmutable::createFromInterface($date)->setTime(...self::DAY_END)) : null;
    }

    public function display(?DateTimeImmutable $date): ?DateTimeImmutable
    {
        return $this->format->toDisplay($date);
    }

    public function isReversed(mixed $start, mixed $end): bool
    {
        return $start instanceof DateTimeInterface && $end instanceof DateTimeInterface && $end->format('Y-m-d') < $start->format('Y-m-d');
    }
}
