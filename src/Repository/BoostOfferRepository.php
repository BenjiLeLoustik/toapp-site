<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BoostOffer;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class BoostOfferRepository extends AbstractRepository
{
    private const ORDER = ['position' => 'ASC', 'id' => 'ASC'];

    protected string $entityClass = BoostOffer::class;

    public function findAllForAdmin(): array
    {
        return $this->findBy([], self::ORDER);
    }

    public function findEnabled(): array
    {
        return $this->findBy(['enabled' => true], self::ORDER);
    }
}
