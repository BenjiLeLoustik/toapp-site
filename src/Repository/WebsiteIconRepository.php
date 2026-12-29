<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteIcon;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteIconRepository extends AbstractRepository
{
    private const ORDER = ['pack' => 'ASC', 'name' => 'ASC', 'id' => 'ASC'];

    protected string $entityClass = WebsiteIcon::class;

    public function findAllForAdmin(): array
    {
        return $this->findBy([], self::ORDER);
    }
}
