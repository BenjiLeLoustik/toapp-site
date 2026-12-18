<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ContactSubject;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ContactSubjectRepository extends AbstractRepository
{
    protected string $entityClass = ContactSubject::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.translations', 't')
            ->addSelect('t')
            ->orderBy('s.position')
            ->addOrderBy('s.id')
            ->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.translations', 't')
            ->addSelect('t')
            ->where('s.enabled = :enabled')
            ->setParameter('enabled', true)
            ->orderBy('s.position')
            ->addOrderBy('s.id')
            ->getResult();
    }
}
