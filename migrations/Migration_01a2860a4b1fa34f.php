<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2860a4b1fa34f extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Let the administrators share tasks on the dashboard';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `admin_task` (`title` VARCHAR(150) NOT NULL, `description` LONGTEXT DEFAULT NULL, `priority` VARCHAR(20) NOT NULL, `status` VARCHAR(20) NOT NULL, `due_at` DATE DEFAULT NULL, `completed_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_B7228BE8D0653174` ON `admin_task` (`status`)');
        $this->addSql('CREATE INDEX `IDX_FC02D486CAE9CACA` ON `admin_task` (`author_id`)');
        $this->addSql('CREATE TABLE `admin_task_assignee` (`task_id` INT NOT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`task_id`, `user_id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_E8C5676D7F95C779` ON `admin_task_assignee` (`user_id`)');
        $this->addSql('ALTER TABLE `admin_task` ADD CONSTRAINT `FK_FC02D486CAE9CACA` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `admin_task_assignee` ADD CONSTRAINT `FK_E60ADF921A4E6184` FOREIGN KEY (`task_id`) REFERENCES `admin_task` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `admin_task_assignee` ADD CONSTRAINT `FK_E8C5676D7F95C779` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `admin_task` DROP FOREIGN KEY `FK_FC02D486CAE9CACA`');
        $this->addSql('ALTER TABLE `admin_task_assignee` DROP FOREIGN KEY `FK_E60ADF921A4E6184`');
        $this->addSql('ALTER TABLE `admin_task_assignee` DROP FOREIGN KEY `FK_E8C5676D7F95C779`');
        $this->addSql('DROP TABLE `admin_task`');
        $this->addSql('DROP TABLE `admin_task_assignee`');
    }
}
