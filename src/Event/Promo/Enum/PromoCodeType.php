<?php

declare(strict_types=1);

namespace App\Event\Promo\Enum;

enum PromoCodeType: string
{
    case Percent = 'percent';
    case Amount = 'amount';
}
