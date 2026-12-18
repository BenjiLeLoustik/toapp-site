<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a28623ce1237cd extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add favorites, waiting lists, site notifications and automatic admin tasks';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `event_favorite` (`created_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `user_id` INT NOT NULL, `event_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_F59C5FF408D57A0A` ON `event_favorite` (`user_id`, `event_id`)');
        $this->addSql('CREATE INDEX `IDX_C86FDDB4E9634696` ON `event_favorite` (`event_id`)');
        $this->addSql('CREATE TABLE `event_waitlist` (`created_at` DATETIME NOT NULL, `notified_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `user_id` INT NOT NULL, `event_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_1914CAC3E48093BA` ON `event_waitlist` (`user_id`, `event_id`)');
        $this->addSql('CREATE INDEX `IDX_E32EE3B2721DE8D2` ON `event_waitlist` (`event_id`, `created_at`)');
        $this->addSql('CREATE TABLE `user_notification` (`type` VARCHAR(60) NOT NULL, `parameters` JSON NOT NULL, `url` VARCHAR(500) DEFAULT NULL, `created_at` DATETIME NOT NULL, `read_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_12F354C7D85CD35E` ON `user_notification` (`user_id`, `read_at`)');
        $this->addSql('CREATE INDEX `IDX_EADCFB81AA79BF37` ON `user_notification` (`user_id`, `created_at`)');
        $this->addSql('ALTER TABLE `admin_task` ADD `link` VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE `admin_task` ADD `source` VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE `admin_task` ADD `source_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_1693CE75AE140835` ON `admin_task` (`source`, `source_id`)');
        $this->addSql('ALTER TABLE `event_favorite` ADD CONSTRAINT `FK_A2ABDE7803EAFFBD` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_favorite` ADD CONSTRAINT `FK_C86FDDB4E9634696` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_waitlist` ADD CONSTRAINT `FK_55D63A8FF0571D58` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_waitlist` ADD CONSTRAINT `FK_AB65F4AA9A36D911` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `user_notification` ADD CONSTRAINT `FK_8667B001A4FCB6E5` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event_favorite` DROP FOREIGN KEY `FK_A2ABDE7803EAFFBD`');
        $this->addSql('ALTER TABLE `event_favorite` DROP FOREIGN KEY `FK_C86FDDB4E9634696`');
        $this->addSql('ALTER TABLE `event_waitlist` DROP FOREIGN KEY `FK_55D63A8FF0571D58`');
        $this->addSql('ALTER TABLE `event_waitlist` DROP FOREIGN KEY `FK_AB65F4AA9A36D911`');
        $this->addSql('ALTER TABLE `user_notification` DROP FOREIGN KEY `FK_8667B001A4FCB6E5`');
        $this->addSql('DROP TABLE `event_favorite`');
        $this->addSql('DROP TABLE `event_waitlist`');
        $this->addSql('DROP TABLE `user_notification`');
        $this->addSql('DROP INDEX `IDX_1693CE75AE140835` ON `admin_task`');
        $this->addSql('ALTER TABLE `admin_task` DROP `link`');
        $this->addSql('ALTER TABLE `admin_task` DROP `source`');
        $this->addSql('ALTER TABLE `admin_task` DROP `source_id`');
    }
}
