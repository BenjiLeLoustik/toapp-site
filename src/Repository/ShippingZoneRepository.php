<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ShippingZone;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ShippingZoneRepository extends AbstractRepository
{
    protected string $entityClass = ShippingZone::class;

    public function findAllForAdmin(): array
    {
        return $this->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
    }

    public function findEnabled(): array
    {
        return $this->findBy(['enabled' => true], ['position' => 'ASC', 'id' => 'ASC']);
    }
}
