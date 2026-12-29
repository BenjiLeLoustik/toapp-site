<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Icon\Enum\IconPack;

class SvgIconBuilder extends AbstractStoredIconBuilder
{
    protected function source(): IconPack
    {
        return IconPack::Svg;
    }
}
