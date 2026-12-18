<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ContactDetail;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ContactDetailRepository extends AbstractRepository
{
    protected string $entityClass = ContactDetail::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.translations', 't')
            ->addSelect('t')
            ->orderBy('d.position')
            ->addOrderBy('d.id')
            ->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.translations', 't')
            ->addSelect('t')
            ->where('d.enabled = :enabled')
            ->setParameter('enabled', true)
            ->orderBy('d.position')
            ->addOrderBy('d.id')
            ->getResult();
    }
}
