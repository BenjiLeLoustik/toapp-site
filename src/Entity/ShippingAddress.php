<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PostalAddressTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Repository\ShippingAddressRepository;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ShippingAddressRepository::class)]
#[ORM\Index(columns: ['user'], unique: true)]
class ShippingAddress
{
    use IdTrait;
    use TimestampableTrait;
    use PostalAddressTrait;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
