<?php

declare(strict_types=1);

namespace App\Country\Enum;

enum LocalitiesState: string
{
    case Missing = 'missing';
    case Outdated = 'outdated';
    case Current = 'current';

    public function isPending(): bool
    {
        return $this !== self::Current;
    }
}
