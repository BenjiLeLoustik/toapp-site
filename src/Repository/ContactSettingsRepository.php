<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ContactSettings;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ContactSettingsRepository extends AbstractRepository
{
    protected string $entityClass = ContactSettings::class;

    public function current(): ?ContactSettings
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.translations', 't')
            ->addSelect('t')
            ->orderBy('s.id')
            ->getResult()[0] ?? null;
    }
}
