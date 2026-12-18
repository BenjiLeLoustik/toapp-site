<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteConfig;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteConfigRepository extends AbstractRepository
{
    protected string $entityClass = WebsiteConfig::class;

    public function current(): ?WebsiteConfig
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.translations', 't')->addSelect('t')
            ->leftJoin('c.defaultLocale', 'l')->addSelect('l')
            ->leftJoin('c.defaultCurrency', 'cu')->addSelect('cu')
            ->orderBy('c.id')
            ->getResult()[0] ?? null;
    }
}
