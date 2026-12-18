<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27e9b9adb1501 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the article table';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `article` (`title` VARCHAR(150) NOT NULL, `excerpt` VARCHAR(300) NOT NULL, `content` LONGTEXT NOT NULL, `cover_path` VARCHAR(255) DEFAULT NULL, `status` VARCHAR(20) NOT NULL, `published_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `slug` VARCHAR(150) NOT NULL, `author_id` INT DEFAULT NULL, `category_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_CAB266A610FF04D3` ON `article` (`slug`)');
        $this->addSql('CREATE INDEX `IDX_A8E1B0EE7DD0840B` ON `article` (`status`, `published_at`)');
        $this->addSql('CREATE INDEX `IDX_8287215DEE53C739` ON `article` (`author_id`)');
        $this->addSql('CREATE INDEX `IDX_323B23C8909E46D8` ON `article` (`category_id`)');
        $this->addSql('ALTER TABLE `article` ADD CONSTRAINT `FK_8287215DEE53C739` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `article` ADD CONSTRAINT `FK_323B23C8909E46D8` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `article` DROP FOREIGN KEY `FK_8287215DEE53C739`');
        $this->addSql('ALTER TABLE `article` DROP FOREIGN KEY `FK_323B23C8909E46D8`');
        $this->addSql('DROP TABLE `article`');
    }
}
