<?php

declare(strict_types=1);

namespace App\Store\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum ProductSort: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Featured = 'featured';
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
}
