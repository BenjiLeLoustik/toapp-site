<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProductCategory;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProductCategoryRepository extends AbstractRepository
{
    protected string $entityClass = ProductCategory::class;

    public function findAllForAdmin(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.translations', 'tr')
            ->addSelect('tr')
            ->orderBy('c.position')
            ->addOrderBy('c.id')
            ->getResult();
    }

    public function findUsed(): array
    {
        $ids = $this->orm->getConnection()->fetchFirstColumn('SELECT DISTINCT `category_id` FROM `product` WHERE `enabled` = 1 AND `category_id` IS NOT NULL');

        return array_values(array_filter(
            $this->findAllForAdmin(),
            static fn (ProductCategory $category): bool => $category->isEnabled() && in_array($category->getId(), array_map('intval', $ids), true),
        ));
    }

    public function countProducts(): array
    {
        $rows = $this->orm->getConnection()->fetchAllAssociative('SELECT `category_id` AS category, COUNT(*) AS total FROM `product` WHERE `category_id` IS NOT NULL GROUP BY `category_id`');

        return array_map('intval', array_column($rows, 'total', 'category'));
    }
}
