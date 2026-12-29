<?php

declare(strict_types=1);

namespace App\Icon\Builder;

interface IconBuilderInterface
{
    public function pack(): string;

    public function build(string $name, array $attributes = []): ?string;

    public function search(array $words, int $limit): array;
}
