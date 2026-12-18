<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2882e3cf9213e extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add task statuses, spaces, links, time spent and activity thread';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `admin_task_activity` (`type` VARCHAR(20) NOT NULL, `content` LONGTEXT DEFAULT NULL, `parameters` JSON NOT NULL, `minutes` INT DEFAULT NULL, `created_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `task_id` INT NOT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_E96338147EC97C35` ON `admin_task_activity` (`task_id`, `created_at`)');
        $this->addSql('CREATE INDEX `IDX_9D6CD9B7D11EA736` ON `admin_task_activity` (`author_id`)');
        $this->addSql('CREATE TABLE `admin_task_space` (`name` VARCHAR(60) NOT NULL, `color` VARCHAR(7) NOT NULL, `icon` VARCHAR(50) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_427B96CB35DE6312` ON `admin_task_space` (`position`)');
        $this->addSql('CREATE TABLE `admin_task_status` (`name` VARCHAR(60) NOT NULL, `color` VARCHAR(7) NOT NULL, `closed` TINYINT(1) NOT NULL DEFAULT 0, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_CA3FEAB65FEAA27E` ON `admin_task_status` (`position`)');
        $this->addSql("INSERT INTO `admin_task_status` (`id`, `name`, `color`, `closed`, `position`) VALUES (1, 'À faire', '#525252', 0, 0), (2, 'En cours', '#0284c7', 0, 1), (3, 'Terminée', '#16a34a', 1, 2)");
        $this->addSql('ALTER TABLE `admin_task` ADD `links` JSON NOT NULL');
        $this->addSql('ALTER TABLE `admin_task` ADD `minutes_spent` INT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE `admin_task` ADD `status_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `admin_task` ADD `space_id` INT DEFAULT NULL');
        $this->addSql("UPDATE `admin_task` SET `links` = '[]', `status_id` = CASE `status` WHEN 'in_progress' THEN 2 WHEN 'done' THEN 3 ELSE 1 END");
        $this->addSql('CREATE INDEX `IDX_9F40F855178021C0` ON `admin_task` (`status_id`)');
        $this->addSql('CREATE INDEX `IDX_B17AEF3C6351C9A1` ON `admin_task` (`space_id`)');
        $this->addSql('DROP INDEX `IDX_B7228BE8D0653174` ON `admin_task`');
        $this->addSql('ALTER TABLE `admin_task` DROP `status`');
        $this->addSql('ALTER TABLE `admin_task_activity` ADD CONSTRAINT `FK_E84C698F55A12C13` FOREIGN KEY (`task_id`) REFERENCES `admin_task` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `admin_task_activity` ADD CONSTRAINT `FK_9D6CD9B7D11EA736` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `admin_task` ADD CONSTRAINT `FK_9F40F855178021C0` FOREIGN KEY (`status_id`) REFERENCES `admin_task_status` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `admin_task` ADD CONSTRAINT `FK_B17AEF3C6351C9A1` FOREIGN KEY (`space_id`) REFERENCES `admin_task_space` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->addSql('ALTER TABLE `admin_task` ADD `status` VARCHAR(20) NOT NULL DEFAULT \'todo\'');
        $this->addSql("UPDATE `admin_task` t LEFT JOIN `admin_task_status` s ON s.`id` = t.`status_id` SET t.`status` = CASE WHEN s.`closed` = 1 THEN 'done' WHEN s.`position` > 0 THEN 'in_progress' ELSE 'todo' END");
        $this->addSql('ALTER TABLE `admin_task` DROP FOREIGN KEY `FK_9F40F855178021C0`');
        $this->addSql('ALTER TABLE `admin_task` DROP FOREIGN KEY `FK_B17AEF3C6351C9A1`');
        $this->addSql('ALTER TABLE `admin_task_activity` DROP FOREIGN KEY `FK_E84C698F55A12C13`');
        $this->addSql('ALTER TABLE `admin_task_activity` DROP FOREIGN KEY `FK_9D6CD9B7D11EA736`');
        $this->addSql('DROP TABLE `admin_task_activity`');
        $this->addSql('DROP TABLE `admin_task_space`');
        $this->addSql('DROP TABLE `admin_task_status`');
        $this->addSql('CREATE INDEX `IDX_B7228BE8D0653174` ON `admin_task` (`status`)');
        $this->addSql('DROP INDEX `IDX_9F40F855178021C0` ON `admin_task`');
        $this->addSql('DROP INDEX `IDX_B17AEF3C6351C9A1` ON `admin_task`');
        $this->addSql('ALTER TABLE `admin_task` DROP `links`');
        $this->addSql('ALTER TABLE `admin_task` DROP `minutes_spent`');
        $this->addSql('ALTER TABLE `admin_task` DROP `status_id`');
        $this->addSql('ALTER TABLE `admin_task` DROP `space_id`');
    }
}
