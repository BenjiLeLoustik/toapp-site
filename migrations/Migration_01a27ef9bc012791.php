<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27ef9bc012791 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Give the articles their own categories';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `article` DROP FOREIGN KEY `FK_323B23C8909E46D8`');
        $this->addSql('CREATE TABLE `article_category` (`id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_44878A6E2810D109` ON `article_category` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `article_category_translation` (`name` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `slug` VARCHAR(150) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_F8EF99E41080E6B5` ON `article_category_translation` (`locale`, `slug`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_6F737504BAC6BC67` ON `article_category_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `article_category_translation` ADD CONSTRAINT `FK_40D3E40311AFE48D` FOREIGN KEY (`translatable_id`) REFERENCES `article_category` (`id`) ON DELETE CASCADE');
        $this->addSql('UPDATE `article` SET `category_id` = NULL');
        $this->addSql('ALTER TABLE `article` ADD CONSTRAINT `FK_323B23C8909E46D8` FOREIGN KEY (`category_id`) REFERENCES `article_category` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `article` DROP FOREIGN KEY `FK_323B23C8909E46D8`');
        $this->addSql('ALTER TABLE `article_category_translation` DROP FOREIGN KEY `FK_40D3E40311AFE48D`');
        $this->addSql('DROP TABLE `article_category`');
        $this->addSql('DROP TABLE `article_category_translation`');
        $this->addSql('UPDATE `article` SET `category_id` = NULL');
        $this->addSql('ALTER TABLE `article` ADD CONSTRAINT `FK_323B23C8909E46D8` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON DELETE SET NULL');
    }
}
