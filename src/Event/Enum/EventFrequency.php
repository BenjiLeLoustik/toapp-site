<?php

declare(strict_types=1);

namespace App\Event\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum EventFrequency: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
}
