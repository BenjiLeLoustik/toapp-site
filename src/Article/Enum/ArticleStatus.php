<?php

declare(strict_types=1);

namespace App\Article\Enum;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Enum\TranslatableEnumTrait;

enum ArticleStatus: string implements TranslatableEnumInterface
{
    use TranslatableEnumTrait;

    case Draft = 'draft';
    case Published = 'published';
}
