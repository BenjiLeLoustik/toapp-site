<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a283f5c5f637e4 extends AbstractMigration
{
    private const HOURS = '{"1":[["09:00","12:00"],["14:00","18:00"]],"2":[["09:00","12:00"],["14:00","18:00"]],"3":[["09:00","12:00"],["14:00","18:00"]],"4":[["09:00","12:00"],["14:00","18:00"]],"5":[["09:00","12:00"],["14:00","18:00"]]}';

    public function getDescription(): string
    {
        return 'Add the contact settings: e-mail, opening hours and automatic reply';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `contact_settings` (`email` VARCHAR(180) DEFAULT NULL, `email_visible` TINYINT(1) NOT NULL, `replies_allowed` TINYINT(1) NOT NULL, `email_as_sender` TINYINT(1) NOT NULL, `hours_visible` TINYINT(1) NOT NULL, `hours` JSON NOT NULL, `auto_reply` VARCHAR(20) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `contact_settings_translation` (`hours_note` VARCHAR(200) DEFAULT NULL, `reply_subject` VARCHAR(150) NOT NULL, `reply_message` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_13667D271961538D` ON `contact_settings_translation` (`translatable_id`, `locale`)');
        $this->addSql("INSERT INTO `contact_settings` (`email`, `email_visible`, `replies_allowed`, `email_as_sender`, `hours_visible`, `hours`, `auto_reply`, `created_at`) SELECT `contact_email`, 1, 1, 0, 0, ?, 'never', NOW() FROM `website_config` ORDER BY `id` LIMIT 1", [self::HOURS]);
        $this->addSql('ALTER TABLE `website_config` DROP `contact_email`');
        $this->addSql('ALTER TABLE `contact_settings_translation` ADD CONSTRAINT `FK_D9CF41112A90A48F` FOREIGN KEY (`translatable_id`) REFERENCES `contact_settings` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_settings_translation` DROP FOREIGN KEY `FK_D9CF41112A90A48F`');
        $this->addSql('ALTER TABLE `website_config` ADD `contact_email` VARCHAR(180) DEFAULT NULL');
        $this->addSql('UPDATE `website_config` SET `contact_email` = (SELECT `email` FROM `contact_settings` ORDER BY `id` LIMIT 1)');
        $this->addSql('DROP TABLE `contact_settings_translation`');
        $this->addSql('DROP TABLE `contact_settings`');
    }
}
