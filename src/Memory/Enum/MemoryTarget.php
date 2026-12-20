<?php

declare(strict_types=1);

namespace App\Memory\Enum;

enum MemoryTarget: string
{
    case Post = 'post';
    case Media = 'media';
    case Comment = 'comment';

    public function key(int $id): string
    {
        return $this->value . ':' . $id;
    }
}
