<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ShopSettingsRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: ShopSettingsRepository::class)]
class ShopSettings implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use TranslatableTrait;

    #[ORM\Column]
    private bool $shopOpen = true;

    public function isShopOpen(): bool
    {
        return $this->shopOpen;
    }

    public function setShopOpen(bool $shopOpen): static
    {
        $this->shopOpen = $shopOpen;

        return $this;
    }
}
