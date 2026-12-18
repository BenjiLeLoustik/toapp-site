<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

class Page
{
    public function __construct(
        private array $items,
        private int $number,
        private int $count,
        private int $total,
    ) {
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    public function getTotal(): int
    {
        return $this->total;
    }
}
