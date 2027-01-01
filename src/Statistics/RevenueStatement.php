<?php

declare(strict_types=1);

namespace App\Statistics;

class RevenueStatement
{
    public const DAILY = ['total', 'offered', 'test', 'converted', 'stripe', 'expenses'];

    private const RATE_BASE = 10000;

    public int $paid;

    public int $vat;

    public int $taxes;

    public int $real;

    public function __construct(
        public array $sums,
        public int $vatRate,
        public int $taxRate,
    ) {
        $this->paid = $sums['total'] - $sums['offered'] - $sums['test'];
        $this->vat = max(0, (int) round($this->paid * $vatRate / (self::RATE_BASE + $vatRate)));
        $this->taxes = max(0, (int) round(($this->paid - $this->vat) * $taxRate / self::RATE_BASE));
        $this->real = $this->paid - $sums['converted'] - $sums['stripe'] - $sums['expenses'] - $this->vat - $this->taxes;
    }

    public function getTotal(): int
    {
        return $this->sums['total'];
    }

    public function getUnpaid(): array
    {
        return $this->lines(['offered', 'test']);
    }

    public function getCosts(): array
    {
        return $this->lines(['converted', 'stripe', 'expenses']);
    }

    public function getLevies(): array
    {
        return array_filter(['vat' => $this->vat, 'taxes' => $this->taxes]);
    }

    private function lines(array $names): array
    {
        return array_filter(array_intersect_key($this->sums, array_flip($names)));
    }
}
