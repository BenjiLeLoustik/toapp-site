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

    public function getScale(): int
    {
        $half = max(1, (int) ceil(max([0, ...array_column($this->points, 'value')]) / 2));
        $magnitude = 10 ** (strlen((string) $half) - 1);

        foreach (self::TICK_FACTORS as $factor) {
            if ($factor * $magnitude >= $half) {
                return 2 * $factor * $magnitude;
            }
        }

        return 2 * $half;
    }
}
