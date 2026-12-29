<?php

declare(strict_types=1);

namespace App\Statistics;

class RevenueChart
{
    private const INTERVALS = 4;

    private const FACTORS = [1, 2, 5, 10];

    private const MINIMUM_STEP = 100;

    private int $lowest;

    private int $highest;

    private int $step;

    public function __construct(
        public array $points,
    ) {
        $values = [0, ...array_column($points, 'total'), ...array_column($points, 'real')];
        $this->step = $this->step(max($values) - min($values));
        $this->lowest = (int) floor(min($values) / $this->step) * $this->step;
        $this->highest = max($this->lowest + $this->step, (int) ceil(max($values) / $this->step) * $this->step);
    }

    public function getTicks(): array
    {
        return array_map(
            fn (int $value): array => ['value' => $value, 'y' => $this->y($value)],
            range($this->highest, $this->lowest, -$this->step),
        );
    }

    public function line(string $name): string
    {
        return implode(' ', $this->coordinates($name));
    }

    public function getGap(): string
    {
        return implode(' ', [...$this->coordinates('total'), ...array_reverse($this->coordinates('real'))]);
    }

    public function y(int $value): float
    {
        return round(($this->highest - $value) / ($this->highest - $this->lowest) * 100, 2);
    }

    private function coordinates(string $name): array
    {
        $count = count($this->points);

        return array_map(
            fn (array $point, int $index): string => round(($index + 0.5) / $count * 100, 2) . ',' . $this->y($point[$name]),
            $this->points,
            array_keys($this->points),
        );
    }

    private function step(int $range): int
    {
        $wanted = max(self::MINIMUM_STEP, (int) ceil($range / self::INTERVALS));
        $magnitude = 10 ** (strlen((string) $wanted) - 1);

        foreach (self::FACTORS as $factor) {
            if ($factor * $magnitude >= $wanted) {
                return $factor * $magnitude;
            }
        }

        return $wanted;
    }
}
