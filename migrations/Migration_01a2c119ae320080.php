<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c119ae320080 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the icon library and move social icons to the brand pack';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `website_icon` (`pack` VARCHAR(20) NOT NULL, `slug` VARCHAR(40) NOT NULL, `name` VARCHAR(50) NOT NULL, `svg` LONGTEXT NOT NULL, `colored` TINYINT(1) NOT NULL, `author` VARCHAR(150) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_691B9DF5A607BDF6` ON `website_icon` (`pack`, `slug`)');
        $this->addSql("UPDATE `website_social_link` SET `icon` = CONCAT('brand:', `icon`) WHERE `icon` IN ('facebook', 'instagram', 'x', 'tiktok', 'youtube')");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql("UPDATE `website_social_link` SET `icon` = SUBSTRING(`icon`, 7) WHERE `icon` LIKE 'brand:%'");
        $this->addSql('DROP TABLE `website_icon`');
    }
}
