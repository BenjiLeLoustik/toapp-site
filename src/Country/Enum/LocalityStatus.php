<?php

declare(strict_types=1);

namespace App\Country\Enum;

enum LocalityStatus: string
{
    case Created = 'created';
    case Missing = 'missing';
}
