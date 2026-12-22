<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ShopSettings;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ShopSettingsRepository extends AbstractRepository
{
    protected string $entityClass = ShopSettings::class;

    public function current(): ?ShopSettings
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.translations', 't')
            ->addSelect('t')
            ->orderBy('s.id')
            ->getResult()[0] ?? null;
    }
}
