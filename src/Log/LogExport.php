<?php

declare(strict_types=1);

namespace App\Log;

class LogExport
{
    public function __construct(
        private string $path,
        private string $name,
        private string $type,
    ) {
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }
}
