<?php

declare(strict_types=1);

namespace App\Memory\Enum;

enum MemoryMediaType: string
{
    case Image = 'image';
    case Video = 'video';
}
