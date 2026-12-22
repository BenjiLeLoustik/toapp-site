<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteLocale;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteLocaleRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteLocale::class;

    public function findEnabled(): array
    {
        return $this->findBy(
            ['enabled' => true],
            ['position' => 'ASC', 'code' => 'ASC']
        );
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['position' => 'ASC', 'code' => 'ASC']);
    }

    public function findOneByCode(string $code): ?WebsiteLocale
    {
        return $this->findOneBy(['code' => $code]);
    }
}
