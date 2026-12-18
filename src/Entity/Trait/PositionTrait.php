<?php

namespace App\Entity\Trait;

use NeoPHP\Package\Orm\Mapping as ORM;

trait PositionTrait
{
    #[ORM\Column(type: 'smallint')]
    private int $position = 0;

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }
}