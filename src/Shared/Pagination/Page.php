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
        private ?int $perPage = null,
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

    public function getPerPage(): ?int
    {
        return $this->perPage;
    }

    public function isResizable(): bool
    {
        return in_array($this->perPage, Paginator::SIZES, true);
    }

    public function getFrom(): int
    {
        return $this->total === 0 || $this->perPage === null ? 0 : ($this->number - 1) * $this->perPage + 1;
    }

    public function getTo(): int
    {
        return $this->perPage === null ? $this->total : min($this->total, $this->number * $this->perPage);
    }

    public function getLinks(): array
    {
        $links = [];
        $previous = 0;

        foreach (range(1, $this->count) as $number) {
            if ($number !== 1 && $number !== $this->count && abs($number - $this->number) > 1) {
                continue;
            }

            if ($number - $previous > 1) {
                $links[] = null;
            }

            $links[] = $number;
            $previous = $number;
        }

        return $links;
    }
}
