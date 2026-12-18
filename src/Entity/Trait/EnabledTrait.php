<?php

namespace App\Entity\Trait;

use NeoPHP\Package\Orm\Mapping as ORM;

trait EnabledTrait
{
    #[ORM\Column]
    private bool $enabled = true;

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }
}