<?php

declare(strict_types=1);

namespace App\Icon\Enum;

enum IconPack: string
{
    case Custom = 'custom';

    public function label(): string
    {
        return 'icon.packs.' . $this->value;
    }
}
