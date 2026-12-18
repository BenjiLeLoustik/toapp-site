<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a28334b9305454 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the admin activity log';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `admin_activity` (`user_name` VARCHAR(200) NOT NULL, `type` VARCHAR(30) NOT NULL, `section` VARCHAR(40) DEFAULT NULL, `subject_id` INT DEFAULT NULL, `subject_name` VARCHAR(200) DEFAULT NULL, `locale` VARCHAR(40) DEFAULT NULL, `changes` JSON NOT NULL, `created_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `user_id` INT DEFAULT NULL, `role_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_503C920CE7C127F1` ON `admin_activity` (`created_at`)');
        $this->addSql('CREATE INDEX `IDX_9927EA9B29CC7649` ON `admin_activity` (`type`)');
        $this->addSql('CREATE INDEX `IDX_E84F2F250B7EFE9C` ON `admin_activity` (`section`, `subject_id`)');
        $this->addSql('CREATE INDEX `IDX_09BAC87853C4AF6C` ON `admin_activity` (`user_id`)');
        $this->addSql('CREATE INDEX `IDX_9F6EE6F89767E24C` ON `admin_activity` (`role_id`)');
        $this->addSql('ALTER TABLE `admin_activity` ADD CONSTRAINT `FK_09BAC87853C4AF6C` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `admin_activity` ADD CONSTRAINT `FK_9F6EE6F89767E24C` FOREIGN KEY (`role_id`) REFERENCES `admin_role` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `admin_activity` DROP FOREIGN KEY `FK_09BAC87853C4AF6C`');
        $this->addSql('ALTER TABLE `admin_activity` DROP FOREIGN KEY `FK_9F6EE6F89767E24C`');
        $this->addSql('DROP TABLE `admin_activity`');
    }
}
