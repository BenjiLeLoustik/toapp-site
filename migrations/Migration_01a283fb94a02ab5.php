<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a283fb94a02ab5 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the custom contact information and show the opening hours';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `contact_detail` (`type` VARCHAR(20) NOT NULL, `value` VARCHAR(500) NOT NULL, `icon` VARCHAR(50) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_6CBAA0A5F4B44E39` ON `contact_detail` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `contact_detail_translation` (`name` VARCHAR(60) NOT NULL, `value` VARCHAR(500) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_9B7D25C93678A856` ON `contact_detail_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `contact_detail_translation` ADD CONSTRAINT `FK_7C13C0C72EC2895D` FOREIGN KEY (`translatable_id`) REFERENCES `contact_detail` (`id`) ON DELETE CASCADE');

        foreach (['phone' => ['company_phone', 'Téléphone'], 'address' => ['company_address', 'Adresse']] as $type => [$column, $name]) {
            $this->addSql('INSERT INTO `contact_detail` (`type`, `value`, `position`, `enabled`, `created_at`) SELECT ?, `' . $column . '`, ?, 1, NOW() FROM `website_config` WHERE `' . $column . "` <> '' ORDER BY `id` LIMIT 1", [$type, $type === 'phone' ? 0 : 1]);
            $this->addSql("INSERT INTO `contact_detail_translation` (`translatable_id`, `locale`, `name`) SELECT `id`, 'fr', ? FROM `contact_detail` WHERE `type` = ?", [$name, $type]);
        }

        $this->addSql('UPDATE `contact_settings` SET `hours_visible` = 1');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_detail_translation` DROP FOREIGN KEY `FK_7C13C0C72EC2895D`');
        $this->addSql('DROP TABLE `contact_detail`');
        $this->addSql('DROP TABLE `contact_detail_translation`');
    }
}
