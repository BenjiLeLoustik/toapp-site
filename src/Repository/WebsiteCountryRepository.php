<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteCountry;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteCountryRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteCountry::class;

    public function findEnabled(): array
    {
        return $this->findBy(
            ['enabled' => true],
            ['position' => 'ASC', 'code' => 'ASC']
        );
    }
}