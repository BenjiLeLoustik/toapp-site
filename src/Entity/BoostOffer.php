<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\BoostFormat;
use App\Repository\BoostOfferRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: BoostOfferRepository::class)]
class BoostOffer
{
    use IdTrait;
    use TimestampableTrait;
    use EnabledTrait;
    use PositionTrait;

    #[ORM\Column(length: 20)]
    private BoostFormat $format = BoostFormat::Top;

    #[ORM\Column(type: 'smallint')]
    private int $days = 1;

    #[ORM\Column]
    private int $price = 0;

    public function getFormat(): BoostFormat
    {
        return $this->format;
    }

    public function setFormat(BoostFormat $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getDays(): int
    {
        return $this->days;
    }

    public function setDays(int $days): static
    {
        $this->days = max(1, $days);

        return $this;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = max(0, $price);

        return $this;
    }
}
