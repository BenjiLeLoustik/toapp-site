<?php

declare(strict_types=1);

namespace App\Event\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum EventPayment: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case OnSite = 'on_site';
    case Tiko = 'tiko';
    case Both = 'both';

    public function acceptsTikos(): bool
    {
        return $this !== self::OnSite;
    }
}
