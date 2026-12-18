<?php

declare(strict_types=1);

namespace App\Review;

use App\Review\Enum\TrustLevel;

class Trust
{
    private TrustLevel $level;

    public function __construct(
        private ?int $score = null,
        private ?float $average = null,
        private int $reviews = 0,
        int $authors = 0,
    ) {
        $this->level = TrustLevel::of($score, $authors);
    }

    public function getScore(): ?int
    {
        return $this->score;
    }

    public function getAverage(): ?float
    {
        return $this->average;
    }

    public function getReviews(): int
    {
        return $this->reviews;
    }

    public function getLevel(): TrustLevel
    {
        return $this->level;
    }
}
