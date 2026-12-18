<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteSocialLink;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteSocialLinkRepository extends AbstractRepository
{
    private const ORDER = ['position' => 'ASC', 'id' => 'ASC'];

    protected string $entityClass = WebsiteSocialLink::class;

    public function findAllForAdmin(): array
    {
        return $this->findBy([], self::ORDER);
    }

    public function findEnabled(): array
    {
        return $this->findBy(['enabled' => true], self::ORDER);
    }
}
