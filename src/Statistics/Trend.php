<?php

declare(strict_types=1);

namespace App\Statistics;

class Trend
{
    private const TICK_FACTORS = [1, 2, 5, 10];

    public function __construct(
        public int $value,
        public int $previous,
        public array $points,
    ) {
    }

    public function getChange(): int
    {
        return $this->value - $this->previous;
    }

    public function getRate(): ?float
    {
        return $this->previous === 0 ? null : $this->getChange() / $this->previous;
    }

    public function getBest(): ?array
    {
        $best = null;

        foreach ($this->points as $point) {
            if ($point['value'] > ($best['value'] ?? 0)) {
                $best = $point;
            }
        }

        return $best;
    }

    public function getScale(): int
    {
        return $this->scale(array_column($this->points, 'value'));
    }

    public function getFullScale(): int
    {
        return $this->scale([...array_column($this->points, 'value'), ...array_column($this->points, 'previous')]);
    }

    private function scale(array $values): int
    {
        $half = max(1, (int) ceil(max([0, ...$values]) / 2));
        $magnitude = 10 ** (strlen((string) $half) - 1);

        foreach (self::TICK_FACTORS as $factor) {
            if ($factor * $magnitude >= $half) {
                return 2 * $factor * $magnitude;
            }
        }

        return 2 * $half;
    }
}
