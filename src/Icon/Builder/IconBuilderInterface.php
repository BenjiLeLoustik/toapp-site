<?php

declare(strict_types=1);

namespace App\Icon\Builder;

use App\Icon\Enum\IconPack;

interface IconBuilderInterface
{
    public function pack(): IconPack;

    public function build(string $name, array $attributes = []): ?string;

    public function catalog(): array;
}
