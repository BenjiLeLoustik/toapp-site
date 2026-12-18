<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27affa4b0b4af extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Categories';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `category` (`icon` VARCHAR(50) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_C25B95E7873C9644` ON `category` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `category_translation` (`name` VARCHAR(100) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `slug` VARCHAR(150) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_13E238579A1217D4` ON `category_translation` (`locale`, `slug`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_7113264F816C5DBA` ON `category_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `category_translation` ADD CONSTRAINT `FK_85A26D05EB1FF976` FOREIGN KEY (`translatable_id`) REFERENCES `category` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `category_translation` DROP FOREIGN KEY `FK_85A26D05EB1FF976`');
        $this->addSql('DROP TABLE `category`');
        $this->addSql('DROP TABLE `category_translation`');
    }
}
