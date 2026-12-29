<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteIconPack;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteIconPackRepository extends AbstractRepository
{
    private const ORDER = ['id' => 'ASC'];

    protected string $entityClass = WebsiteIconPack::class;

    public function findAllForAdmin(): array
    {
        return $this->findBy([], self::ORDER);
    }

    public function findEnabled(): array
    {
        return $this->findBy(['enabled' => true], self::ORDER);
    }
}
