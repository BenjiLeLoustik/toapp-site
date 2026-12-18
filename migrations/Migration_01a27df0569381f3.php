<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27df0569381f3 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Website countries';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `website_country` (`code` VARCHAR(2) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_C5EBAEE245EE41C4` ON `website_country` (`code`)');

        foreach (['FR', 'BE', 'CH', 'LU', 'CA'] as $position => $code) {
            $this->addSql(sprintf(
                "INSERT INTO `website_country` (`code`, `enabled`, `position`, `created_at`) VALUES ('%s', 1, %d, NOW())",
                $code,
                $position
            ));
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('DROP TABLE `website_country`');
    }
}
