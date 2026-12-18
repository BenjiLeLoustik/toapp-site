<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27e29056c6ad1 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Localities';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `locality` (`country_code` VARCHAR(2) NOT NULL, `postal_code` VARCHAR(20) DEFAULT NULL, `name` VARCHAR(180) NOT NULL, `search` VARCHAR(200) NOT NULL, `region` VARCHAR(100) DEFAULT NULL, `department` VARCHAR(100) DEFAULT NULL, `latitude` DOUBLE PRECISION NOT NULL, `longitude` DOUBLE PRECISION NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_4C3B1A689E8187AD` ON `locality` (`country_code`, `search`)');
        $this->addSql('CREATE INDEX `IDX_9E8751E785707E46` ON `locality` (`postal_code`)');
        $this->addSql('ALTER TABLE `city` ADD `area` VARCHAR(100) DEFAULT NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('DROP TABLE `locality`');
        $this->addSql('ALTER TABLE `city` DROP `area`');
    }
}
