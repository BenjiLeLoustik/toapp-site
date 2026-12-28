<?php

declare(strict_types=1);

namespace App\Event\Promo\Enum;

enum PromoCodeState: string
{
    case Active = 'active';
    case Disabled = 'disabled';
    case Expired = 'expired';
    case Exhausted = 'exhausted';
    case Currency = 'currency';
}
