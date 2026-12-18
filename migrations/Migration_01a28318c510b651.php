<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a28318c510b651 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the admin roles and give full access to the current administrators';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `admin_role` (`name` VARCHAR(60) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `color` VARCHAR(7) NOT NULL, `icon` VARCHAR(50) NOT NULL, `full_access` TINYINT(1) NOT NULL, `permissions` JSON NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('ALTER TABLE `user` ADD `admin_role_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_3FC1BD09BABCE75A` ON `user` (`admin_role_id`)');
        $this->addSql('ALTER TABLE `user` ADD CONSTRAINT `FK_3FC1BD09BABCE75A` FOREIGN KEY (`admin_role_id`) REFERENCES `admin_role` (`id`) ON DELETE SET NULL');
        $this->addSql("INSERT INTO `admin_role` (`name`, `description`, `color`, `icon`, `full_access`, `permissions`, `created_at`, `position`) VALUES ('Administrateur', 'Accès à toute l’administration, y compris les rôles et les comptes de l’équipe.', '#4f46e5', 'shield-check', 1, '[]', NOW(), 0), ('Développeur', 'Logs, textes, langues, réglages et maintenance du site.', '#0284c7', 'code-xml', 0, '[\"admin.locales\", \"admin.translations\", \"admin.config\", \"admin.maintenances\", \"admin.logs\"]', NOW(), 1), ('Rédacteur', 'Articles du blog et newsletters.', '#16a34a', 'pen-line', 0, '[\"admin.articles\", \"admin.blog_categories\", \"admin.newsletters\"]', NOW(), 2), ('Modérateur', 'Évènements, signalements, comptes des membres et logs.', '#ea580c', 'gavel', 0, '[\"admin.events\", \"admin.reports\", \"admin.users\", \"admin.logs\"]', NOW(), 3)");
        $this->addSql("UPDATE `user` SET `admin_role_id` = (SELECT `id` FROM `admin_role` WHERE `full_access` = 1 LIMIT 1) WHERE JSON_CONTAINS(`roles`, '\"ROLE_ADMIN\"')");
        $this->addSql("UPDATE `user` SET `roles` = JSON_REMOVE(`roles`, JSON_UNQUOTE(JSON_SEARCH(`roles`, 'one', 'ROLE_ADMIN'))) WHERE JSON_CONTAINS(`roles`, '\"ROLE_ADMIN\"')");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql("UPDATE `user` SET `roles` = JSON_ARRAY_APPEND(`roles`, '$', 'ROLE_ADMIN') WHERE `admin_role_id` IN (SELECT `id` FROM `admin_role` WHERE `full_access` = 1)");
        $this->addSql('ALTER TABLE `user` DROP FOREIGN KEY `FK_3FC1BD09BABCE75A`');
        $this->addSql('DROP TABLE `admin_role`');
        $this->addSql('DROP INDEX `IDX_3FC1BD09BABCE75A` ON `user`');
        $this->addSql('ALTER TABLE `user` DROP `admin_role_id`');
    }
}
