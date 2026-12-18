<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Newsletter;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class NewsletterRepository extends AbstractRepository
{
    protected string $entityClass = Newsletter::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('n')
            ->leftJoin('n.translations', 't')
            ->addSelect('t')
            ->orderBy('n.id', 'DESC')
            ->getResult();
    }
}
