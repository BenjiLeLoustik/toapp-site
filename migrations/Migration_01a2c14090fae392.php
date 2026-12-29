<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c14090fae392 extends AbstractMigration
{
    private const TABLES = [
        'admin_role', 'admin_task_space', 'category', 'contact_detail', 'contact_subject',
        'establishment_amenity', 'establishment_type', 'event_option', 'provider_category', 'website_social_link',
    ];

    public function getDescription(): string
    {
        return 'Merge the Flaticon and SVG icon packs into a custom pack';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        foreach (self::TABLES as $table) {
            $this->addSql("UPDATE `$table` t JOIN `website_icon` f ON f.`pack` = 'flaticon' AND t.`icon` = CONCAT('flaticon:', f.`slug`) JOIN `website_icon` s ON s.`pack` = 'svg' AND s.`slug` = f.`slug` SET t.`icon` = CONCAT(t.`icon`, '-fl')");
            $this->addSql("UPDATE `$table` SET `icon` = CONCAT('custom:', SUBSTRING_INDEX(`icon`, ':', -1)) WHERE `icon` LIKE 'flaticon:%' OR `icon` LIKE 'svg:%'");
        }

        $this->addSql("UPDATE `website_icon` f JOIN `website_icon` s ON s.`pack` = 'svg' AND s.`slug` = f.`slug` SET f.`slug` = CONCAT(f.`slug`, '-fl') WHERE f.`pack` = 'flaticon'");
        $this->addSql("DELETE FROM `website_icon_pack` WHERE `slug` = 'flaticon' AND `source` IS NULL");
        $this->addSql("UPDATE `website_icon_pack` SET `slug` = 'custom', `name` = 'Personnalisé' WHERE `slug` = 'svg'");
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_DFEE0FDEE8073D62` ON `website_icon` (`slug`)');
        $this->addSql('DROP INDEX `UNIQ_691B9DF5A607BDF6` ON `website_icon`');
        $this->addSql('ALTER TABLE `website_icon` DROP `pack`');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `website_icon` ADD `pack` VARCHAR(20) NOT NULL');
        $this->addSql("UPDATE `website_icon` SET `pack` = 'svg'");
        $this->addSql("UPDATE `website_icon_pack` SET `slug` = 'svg', `name` = 'SVG' WHERE `slug` = 'custom'");
        $this->addSql("INSERT INTO `website_icon_pack` (`slug`, `name`, `samples`, `total`, `created_at`, `enabled`) VALUES ('flaticon', 'Flaticon', '[]', 0, NOW(), 1)");

        foreach (self::TABLES as $table) {
            $this->addSql("UPDATE `$table` SET `icon` = CONCAT('svg:', SUBSTRING(`icon`, 8)) WHERE `icon` LIKE 'custom:%'");
        }

        $this->addSql('CREATE UNIQUE INDEX `UNIQ_691B9DF5A607BDF6` ON `website_icon` (`pack`, `slug`)');
        $this->addSql('DROP INDEX `UNIQ_DFEE0FDEE8073D62` ON `website_icon`');
    }
}
