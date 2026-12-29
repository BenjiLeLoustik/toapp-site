<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c123054ef69c extends AbstractMigration
{
    private const PACKS = [
        ['lucide', 'Lucide', 'ISC', 'https://lucide.dev/license', '["music","heart","camera","map-pin","star"]'],
        ['brand', 'Marques', null, null, '[]'],
        ['flaticon', 'Flaticon', null, null, '[]'],
        ['svg', 'SVG', null, null, '[]'],
    ];

    public function getDescription(): string
    {
        return 'Add icon packs installed from a CDN';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `website_icon_pack` (`slug` VARCHAR(40) NOT NULL, `name` VARCHAR(100) NOT NULL, `source` VARCHAR(255) DEFAULT NULL, `version` VARCHAR(30) DEFAULT NULL, `author` VARCHAR(150) DEFAULT NULL, `license` VARCHAR(100) DEFAULT NULL, `license_url` VARCHAR(255) DEFAULT NULL, `total` INT NOT NULL, `samples` JSON NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_FB3B08EE1C26EC6B` ON `website_icon_pack` (`slug`)');
        $this->addSql('CREATE TABLE `website_icon_pack_item` (`name` VARCHAR(80) NOT NULL, `svg` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `pack_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_628B443BC9A3A21E` ON `website_icon_pack_item` (`pack_id`, `name`)');
        $this->addSql('ALTER TABLE `admin_role` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `admin_task_space` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `category` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `contact_detail` MODIFY `icon` VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE `contact_subject` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `establishment_amenity` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `establishment_type` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `event_option` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `provider_category` MODIFY `icon` VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE `website_icon_pack_item` ADD CONSTRAINT `FK_7387E17FC596D94C` FOREIGN KEY (`pack_id`) REFERENCES `website_icon_pack` (`id`) ON DELETE CASCADE');

        foreach (self::PACKS as $pack) {
            $this->addSql('INSERT INTO `website_icon_pack` (`slug`, `name`, `license`, `license_url`, `samples`, `total`, `created_at`, `enabled`) VALUES (?, ?, ?, ?, ?, 0, NOW(), 1)', $pack);
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `website_icon_pack_item` DROP FOREIGN KEY `FK_7387E17FC596D94C`');
        $this->addSql('DROP TABLE `website_icon_pack`');
        $this->addSql('DROP TABLE `website_icon_pack_item`');
        $this->addSql('ALTER TABLE `admin_role` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `admin_task_space` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `category` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `contact_detail` MODIFY `icon` VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE `contact_subject` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `establishment_amenity` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `establishment_type` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `event_option` MODIFY `icon` VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE `provider_category` MODIFY `icon` VARCHAR(50) NOT NULL');
    }
}
