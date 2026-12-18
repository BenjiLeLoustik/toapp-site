<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a273c438da1d85 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `website_config` (`name` VARCHAR(100) NOT NULL, `contact_email` VARCHAR(180) DEFAULT NULL, `timezone` VARCHAR(64) NOT NULL, `distance_unit` VARCHAR(2) NOT NULL, `search_radius` SMALLINT NOT NULL, `logo_path` VARCHAR(255) DEFAULT NULL, `favicon_path` VARCHAR(255) DEFAULT NULL, `social_links` JSON NOT NULL, `periods` JSON NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `default_locale_id` INT DEFAULT NULL, `default_currency_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_A8BBE59AA55BE5F1` ON `website_config` (`default_locale_id`)');
        $this->addSql('CREATE INDEX `IDX_597CA95EF6B4C59A` ON `website_config` (`default_currency_id`)');
        $this->addSql('CREATE TABLE `website_config_translation` (`slogan` VARCHAR(180) DEFAULT NULL, `meta_title` VARCHAR(70) DEFAULT NULL, `meta_description` VARCHAR(160) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_027E37D18DA6926C` ON `website_config_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `website_currency` (`code` VARCHAR(10) NOT NULL, `decimals` SMALLINT NOT NULL, `symbol` VARCHAR(10) DEFAULT NULL, `rate` NUMERIC(20, 10) NOT NULL, `rate_updated_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_4815048A7941E73E` ON `website_currency` (`code`)');
        $this->addSql('CREATE TABLE `website_locale` (`code` VARCHAR(10) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_5944C89F38291794` ON `website_locale` (`code`)');
        $this->addSql('CREATE TABLE `website_maintenance` (`enabled` TINYINT(1) NOT NULL, `starts_at` DATETIME DEFAULT NULL, `ends_at` DATETIME DEFAULT NULL, `allowed_ips` JSON NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_7B14E9EAC9FD3DDC` ON `website_maintenance` (`enabled`, `starts_at`, `ends_at`)');
        $this->addSql('CREATE TABLE `website_maintenance_translation` (`title` VARCHAR(150) DEFAULT NULL, `message` LONGTEXT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_ABE19228EA3744D3` ON `website_maintenance_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `website_config` ADD CONSTRAINT `FK_A8BBE59AA55BE5F1` FOREIGN KEY (`default_locale_id`) REFERENCES `website_locale` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `website_config` ADD CONSTRAINT `FK_597CA95EF6B4C59A` FOREIGN KEY (`default_currency_id`) REFERENCES `website_currency` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `website_config_translation` ADD CONSTRAINT `FK_71503A0B32CB9B80` FOREIGN KEY (`translatable_id`) REFERENCES `website_config` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `website_maintenance_translation` ADD CONSTRAINT `FK_03CEA631DCC3CCF9` FOREIGN KEY (`translatable_id`) REFERENCES `website_maintenance` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `website_config` DROP FOREIGN KEY `FK_A8BBE59AA55BE5F1`');
        $this->addSql('ALTER TABLE `website_config` DROP FOREIGN KEY `FK_597CA95EF6B4C59A`');
        $this->addSql('ALTER TABLE `website_config_translation` DROP FOREIGN KEY `FK_71503A0B32CB9B80`');
        $this->addSql('ALTER TABLE `website_maintenance_translation` DROP FOREIGN KEY `FK_03CEA631DCC3CCF9`');
        $this->addSql('DROP TABLE `website_config`');
        $this->addSql('DROP TABLE `website_config_translation`');
        $this->addSql('DROP TABLE `website_currency`');
        $this->addSql('DROP TABLE `website_locale`');
        $this->addSql('DROP TABLE `website_maintenance`');
        $this->addSql('DROP TABLE `website_maintenance_translation`');
    }
}
