<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProductVariant;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ProductVariantRepository extends AbstractRepository
{
    protected string $entityClass = ProductVariant::class;

    public function lock(array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            return;
        }

        sort($ids);
        $this->orm->getConnection()->fetchFirstColumn(sprintf(
            'SELECT `id` FROM `product_variant` WHERE `id` IN (%s) ORDER BY `id` FOR UPDATE',
            implode(', ', $ids),
        ));

        foreach ($ids as $id) {
            $variant = $this->find($id);

            if ($variant !== null) {
                $this->orm->refresh($variant);
            }
        }
    }

    public function moveStock(ProductVariant $variant, int $quantity): void
    {
        $this->orm->getConnection()->executeStatement(
            'UPDATE `product_variant` SET `stock` = `stock` + :quantity WHERE `id` = :id AND `stock` IS NOT NULL',
            ['quantity' => $quantity, 'id' => $variant->getId()],
        );
        $this->orm->refresh($variant);
    }

    public function sizes(): array
    {
        return array_map('strval', $this->orm->getConnection()->fetchFirstColumn(
            'SELECT v.`size` FROM `product_variant` v JOIN `product` p ON p.`id` = v.`product_id` WHERE p.`enabled` = 1 AND v.`enabled` = 1 AND v.`size` IS NOT NULL GROUP BY v.`size` ORDER BY MIN(v.`position`), v.`size`',
        ));
    }
}
