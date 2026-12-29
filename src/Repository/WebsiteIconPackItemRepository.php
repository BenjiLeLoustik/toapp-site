<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebsiteIconPack;
use App\Entity\WebsiteIconPackItem;
use App\Helper\StringHelper;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class WebsiteIconPackItemRepository extends AbstractRepository
{
    private const BATCH = 200;

    protected string $entityClass = WebsiteIconPackItem::class;

    public function svgs(string $pack, array $names): array
    {
        if ($names === []) {
            return [];
        }

        $svgs = [];

        foreach ($this->orm->getConnection()->fetchAllAssociative(
            'SELECT i.name, i.svg FROM website_icon_pack_item i INNER JOIN website_icon_pack p ON p.id = i.pack_id WHERE p.slug = ? AND i.name IN (' . $this->marks($names) . ')',
            [$pack, ...array_values($names)],
        ) as $row) {
            $svgs[$row['name']] = $row['svg'];
        }

        return $svgs;
    }

    public function names(string $pack, array $words): array
    {
        $sql = 'SELECT i.name FROM website_icon_pack_item i INNER JOIN website_icon_pack p ON p.id = i.pack_id WHERE p.slug = ?';
        $parameters = [$pack];

        foreach ($words as $terms) {
            $sql .= ' AND (' . implode(' OR ', array_fill(0, count($terms), 'i.name LIKE ?')) . ')';

            foreach ($terms as $term) {
                $parameters[] = '%' . StringHelper::escapeLike($term) . '%';
            }
        }

        return $this->orm->getConnection()->fetchFirstColumn($sql . ' ORDER BY i.name', $parameters);
    }

    public function replace(WebsiteIconPack $pack, array $svgs, array $kept): void
    {
        $connection = $this->orm->getConnection();
        $connection->executeStatement(
            'DELETE FROM website_icon_pack_item WHERE pack_id = ?' . ($kept === [] ? '' : ' AND name NOT IN (' . $this->marks($kept) . ')'),
            [$pack->getId(), ...array_values($kept)],
        );

        foreach (array_chunk($svgs, self::BATCH, true) as $chunk) {
            $parameters = [];

            foreach ($chunk as $name => $svg) {
                array_push($parameters, $pack->getId(), (string) $name, $svg);
            }

            $connection->executeStatement(
                'INSERT INTO website_icon_pack_item (pack_id, name, svg) VALUES ' . implode(', ', array_fill(0, count($chunk), '(?, ?, ?)')) . ' ON DUPLICATE KEY UPDATE svg = VALUES(svg)',
                $parameters,
            );
        }
    }

    private function marks(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
