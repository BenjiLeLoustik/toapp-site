<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteCurrency;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteCurrencyRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteCurrency::class;

    public function findEnabled(): array
    {
        return $this->findBy(
            ['enabled' => true],
            ['position' => 'ASC', 'code' => 'ASC']
        );
    }

    public function findOneByCode(string $code): ?WebsiteCurrency
    {
        return $this->findOneBy(['code' => strtoupper($code)]);
    }
}
