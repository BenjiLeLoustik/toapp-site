<?php

declare(strict_types=1);

namespace App\Event;

use App\Service\FormatContext;
use App\Website\Period\Enum\Period;
use App\Website\Period\PeriodSlot;
use App\Website\WebsiteContext;

class EventPeriod
{
    public function __construct(
        private WebsiteContext $website,
        private FormatContext $format,
    ) {
    }

    public function current(): PeriodSlot
    {
        return $this->slot($this->website->period()->current());
    }

    public function other(): PeriodSlot
    {
        return $this->slot($this->website->period()->current()->other());
    }

    private function slot(Period $period): PeriodSlot
    {
        return new PeriodSlot($this->website->period()->range($period), $this->format->timezone());
    }
}
