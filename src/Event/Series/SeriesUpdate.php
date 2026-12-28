<?php

declare(strict_types=1);

namespace App\Event\Series;

use App\Entity\Event;

class SeriesUpdate
{
    public int $updated = 0;

    private array $failed = [];

    private array $skipped = [];

    public function addFailures(array $emails): void
    {
        $this->failed = array_values(array_unique([...$this->failed, ...$emails]));
    }

    public function skip(Event $event): void
    {
        $this->skipped[] = $event;
    }

    public function getFailed(): array
    {
        return $this->failed;
    }

    public function getSkipped(): array
    {
        return $this->skipped;
    }
}
