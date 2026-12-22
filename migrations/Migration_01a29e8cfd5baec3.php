<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29e8cfd5baec3 extends AbstractMigration
{
    private const PACKS = [500, 1000, 2000, 5000, 10000];

    private const FEATURED = 2000;

    public function getDescription(): string
    {
        return 'Add Tiko packs';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `tiko_pack` (`tikos` INT NOT NULL, `price` INT NOT NULL, `featured` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');

        foreach (self::PACKS as $position => $amount) {
            $this->addSql(
                'INSERT INTO `tiko_pack` (`tikos`, `price`, `featured`, `created_at`, `enabled`, `position`) VALUES (?, ?, ?, NOW(), 1, ?)',
                [$amount, $amount, (int) ($amount === self::FEATURED), $position],
            );
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('DROP TABLE `tiko_pack`');
    }
}
