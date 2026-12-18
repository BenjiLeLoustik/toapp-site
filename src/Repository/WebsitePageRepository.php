<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsitePage;
use App\Page\Enum\PageType;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class WebsitePageRepository extends AbstractRepository
{
    protected string $entityClass = WebsitePage::class;

    public function findAllForAdmin(): array
    {
        return $this->createOrderedQuery()->getResult();
    }

    public function findEnabled(): array
    {
        return $this->createOrderedQuery()
            ->where('p.enabled = :enabled')
            ->setParameter('enabled', true)
            ->getResult();
    }

    public function findOneByType(PageType $type): ?WebsitePage
    {
        return $this->findOneBy(['type' => $type]);
    }

    private function createOrderedQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.translations', 't')
            ->addSelect('t')
            ->orderBy('p.position')
            ->addOrderBy('p.id');
    }
}
