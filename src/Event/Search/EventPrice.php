<?php

declare(strict_types=1);

namespace App\Event\Search;

enum EventPrice: string
{
    case Free = 'free';
    case Under10 = '10';
    case Under25 = '25';
    case Under50 = '50';

    public function limit(): float
    {
        return $this === self::Free ? 0.0 : (float) $this->value;
    }

    public function accepts(float $price): bool
    {
        return $price <= $this->limit();
    }
}
