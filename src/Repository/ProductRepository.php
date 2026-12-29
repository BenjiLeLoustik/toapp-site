<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use App\Helper\StringHelper;
use App\Store\Enum\ProductSort;
use App\Store\Enum\ProductType;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class ProductRepository extends AbstractRepository
{
    protected string $entityClass = Product::class;

    public function createSearchQuery(string $query, ?ProductType $type, ?int $category, ?bool $enabled): QueryBuilder
    {
        $builder = $this->filter($this->createQueryBuilder('p')->orderBy('p.id', 'DESC'), $query, $type, $category);

        if ($enabled !== null) {
            $builder->andWhere('p.enabled = :enabled')->setParameter('enabled', $enabled);
        }

        return $builder;
    }

    public function createCatalogQuery(string $query, ?ProductType $type, ?int $category, ?string $size, ProductSort $sort): QueryBuilder
    {
        $builder = $this->filter(
            $this->createQueryBuilder('p')->where('p.enabled = :enabled')->setParameter('enabled', true),
            $query,
            $type,
            $category,
        );

        if ($size !== null) {
            $this->restrict($builder, $this->orm->getConnection()->fetchFirstColumn(
                'SELECT DISTINCT `product_id` FROM `product_variant` WHERE `size` = :size AND `enabled` = 1 AND (`stock` IS NULL OR `stock` > 0)',
                ['size' => $size],
            ), 'sizes');
        }

        return match ($sort) {
            ProductSort::Featured => $builder->orderBy('p.featured', 'DESC')->addOrderBy('p.id', 'DESC'),
            ProductSort::Newest => $builder->orderBy('p.id', 'DESC'),
            ProductSort::PriceAsc => $builder->orderBy('p.price', 'ASC')->addOrderBy('p.id', 'DESC'),
            ProductSort::PriceDesc => $builder->orderBy('p.price', 'DESC')->addOrderBy('p.id', 'DESC'),
        };
    }

    public function findEnabled(int $limit): array
    {
        return $this->findBy(['enabled' => true], ['id' => 'DESC'], $limit);
    }

    private function filter(QueryBuilder $builder, string $query, ?ProductType $type, ?int $category): QueryBuilder
    {
        if ($query !== '') {
            $this->restrict($builder, $this->orm->getConnection()->fetchFirstColumn(
                'SELECT `translatable_id` FROM `product_translation` WHERE `name` LIKE :name OR `description` LIKE :description UNION SELECT `product_id` FROM `product_variant` WHERE `sku` LIKE :sku OR `color_name` LIKE :color',
                array_fill_keys(['name', 'description', 'sku', 'color'], '%' . StringHelper::escapeLike($query) . '%'),
            ), 'matches');
        }

        if ($type !== null) {
            $builder->andWhere('p.type = :type')->setParameter('type', $type->value);
        }

        if ($category !== null) {
            $builder->andWhere('p.category = :category')->setParameter('category', $category);
        }

        return $builder;
    }

    private function restrict(QueryBuilder $builder, array $ids, string $parameter): void
    {
        $builder->andWhere(sprintf('p.id IN (:%s)', $parameter))->setParameter($parameter, $ids === [] ? [0] : array_map('intval', $ids));
    }
}
