<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\EventFrequency;
use App\Repository\EventSeriesRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EventSeriesRepository::class)]
class EventSeries
{
    use IdTrait;
    use TimestampableTrait;

    #[ORM\Column(length: 20)]
    private EventFrequency $frequency = EventFrequency::Weekly;

    public function getFrequency(): EventFrequency
    {
        return $this->frequency;
    }

    public function setFrequency(EventFrequency $frequency): static
    {
        $this->frequency = $frequency;

        return $this;
    }
}
