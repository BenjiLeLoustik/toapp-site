<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a28320c040afec extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Translate the name and the description of the admin roles';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `admin_role_translation` (`name` VARCHAR(60) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3E929687C2C072DA` ON `admin_role_translation` (`translatable_id`, `locale`)');
        $this->addSql("INSERT INTO `admin_role_translation` (`translatable_id`, `locale`, `name`, `description`) SELECT `id`, 'fr', `name`, `description` FROM `admin_role`");
        $this->addSql('ALTER TABLE `admin_role` DROP `name`');
        $this->addSql('ALTER TABLE `admin_role` DROP `description`');
        $this->addSql('ALTER TABLE `admin_role_translation` ADD CONSTRAINT `FK_14C657DBCA47C32D` FOREIGN KEY (`translatable_id`) REFERENCES `admin_role` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `admin_role` ADD `name` VARCHAR(60) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE `admin_role` ADD `description` VARCHAR(255) DEFAULT NULL');
        $this->addSql("UPDATE `admin_role` r JOIN `admin_role_translation` t ON t.`translatable_id` = r.`id` AND t.`locale` = 'fr' SET r.`name` = t.`name`, r.`description` = t.`description`");
        $this->addSql('ALTER TABLE `admin_role` ALTER `name` DROP DEFAULT');
        $this->addSql('ALTER TABLE `admin_role_translation` DROP FOREIGN KEY `FK_14C657DBCA47C32D`');
        $this->addSql('DROP TABLE `admin_role_translation`');
    }
}
