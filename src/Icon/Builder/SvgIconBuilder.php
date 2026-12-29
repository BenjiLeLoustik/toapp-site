<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Icon\Enum\IconPack;

class SvgIconBuilder extends AbstractStoredIconBuilder
{
    public function pack(): IconPack
    {
        return IconPack::Svg;
    }
}
