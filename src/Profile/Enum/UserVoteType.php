<?php

declare(strict_types=1);

namespace App\Profile\Enum;

enum UserVoteType: string
{
    case Popularity = 'popularity';
    case Trust = 'trust';
}
