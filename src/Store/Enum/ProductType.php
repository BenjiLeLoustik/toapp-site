<?php

declare(strict_types=1);

namespace App\Store\Enum;

use App\Icon\Enum\Icon;
use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum ProductType: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Physical = 'physical';
    case Digital = 'digital';

    public function icon(): Icon
    {
        return match ($this) {
            self::Physical => Icon::Package,
            self::Digital => Icon::Download,
        };
    }
}
