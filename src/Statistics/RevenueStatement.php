<?php

declare(strict_types=1);

namespace App\Statistics;

class RevenueStatement
{
    public const DAILY = ['total', 'offered', 'test', 'converted', 'stripe', 'expenses'];

    private const RATE_BASE = 10000;

    public int $vat;

    public int $taxes;

    public int $real;

    public function __construct(
        public array $sums,
        int $vatRate,
        int $taxRate,
    ) {
        $paid = $sums['total'] - $sums['offered'] - $sums['test'];
        $this->vat = max(0, (int) round($paid * $vatRate / (self::RATE_BASE + $vatRate)));
        $this->taxes = max(0, (int) round(($paid - $this->vat) * $taxRate / self::RATE_BASE));
        $this->real = $paid - $sums['converted'] - $sums['stripe'] - $sums['expenses'] - $this->vat - $this->taxes;
    }

    public function getTotal(): int
    {
        return $this->sums['total'];
    }

    public function getDeductions(): array
    {
        return [
            'offered' => $this->sums['offered'],
            'test' => $this->sums['test'],
            'converted' => $this->sums['converted'],
            'stripe' => $this->sums['stripe'],
            'expenses' => $this->sums['expenses'],
            'vat' => $this->vat,
            'taxes' => $this->taxes,
        ];
    }
}
