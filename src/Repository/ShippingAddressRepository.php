<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ShippingAddress;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ShippingAddressRepository extends AbstractRepository
{
    protected string $entityClass = ShippingAddress::class;

    public function findOneByUser(User $user): ?ShippingAddress
    {
        return $this->findOneBy(['user' => $user]);
    }
}
