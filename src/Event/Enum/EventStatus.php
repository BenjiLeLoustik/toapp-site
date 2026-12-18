<?php

namespace App\Event\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum EventStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';
}
