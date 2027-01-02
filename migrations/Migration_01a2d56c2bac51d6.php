<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2d56c2bac51d6 extends AbstractMigration
{
    private const LOCALE = 'fr';

    private const PLANS = [
        ['Membre', 'Pour organiser de temps en temps.', 'users', 1, 0, 0, 3, 0, null],
        ['Membre Plus', 'Pour organiser plus souvent.', 'star', 0, 0, 500, 10, 0, null],
        ['Organisateur Plus', 'Pour suivre et faire grandir votre audience.', 'chart-column', 0, 1, 1500, 20, 1, null],
        ['Organisateur Premium', 'Pour les professionnels, sans limite.', 'crown', 0, 0, 3000, null, 1, 'large'],
    ];

    public function getDescription(): string
    {
        return 'Add the membership plans';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `membership` (`price` INT NOT NULL, `reference` VARCHAR(20) DEFAULT NULL, `renewing` TINYINT(1) NOT NULL, `starts_at` DATETIME NOT NULL, `ends_at` DATETIME DEFAULT NULL, `reminded_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT NOT NULL, `plan_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3EB9EB92DF67DBAB` ON `membership` (`user_id`)');
        $this->addSql('CREATE INDEX `IDX_7695556D31B5D858` ON `membership` (`ends_at`)');
        $this->addSql('CREATE INDEX `IDX_658F807729D7F99C` ON `membership` (`plan_id`)');
        $this->addSql('CREATE TABLE `membership_plan` (`icon` VARCHAR(100) NOT NULL, `standard` TINYINT(1) NOT NULL, `featured` TINYINT(1) NOT NULL, `price` INT NOT NULL, `event_limit` SMALLINT DEFAULT NULL, `statistics` TINYINT(1) NOT NULL, `event_format` VARCHAR(20) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_035EC8E979899066` ON `membership_plan` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `membership_plan_translation` (`name` VARCHAR(100) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_1B97D9502148933C` ON `membership_plan_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `user` ADD `event_format` VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE `membership` ADD CONSTRAINT `FK_3EB9EB92DF67DBAB` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `membership` ADD CONSTRAINT `FK_658F807729D7F99C` FOREIGN KEY (`plan_id`) REFERENCES `membership_plan` (`id`)');
        $this->addSql('ALTER TABLE `membership_plan_translation` ADD CONSTRAINT `FK_83FBC1E28F1C4AB1` FOREIGN KEY (`translatable_id`) REFERENCES `membership_plan` (`id`) ON DELETE CASCADE');

        foreach (self::PLANS as $position => $plan) {
            $name = array_shift($plan);
            $description = array_shift($plan);
            $this->addSql('INSERT INTO `membership_plan` (`icon`, `standard`, `featured`, `price`, `event_limit`, `statistics`, `event_format`, `created_at`, `position`, `enabled`) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, 1)', [...$plan, $position]);
            $this->addSql('INSERT INTO `membership_plan_translation` (`name`, `description`, `locale`, `translatable_id`) SELECT ?, ?, ?, `id` FROM `membership_plan` WHERE `position` = ?', [$name, $description, self::LOCALE, $position]);
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `membership` DROP FOREIGN KEY `FK_3EB9EB92DF67DBAB`');
        $this->addSql('ALTER TABLE `membership` DROP FOREIGN KEY `FK_658F807729D7F99C`');
        $this->addSql('ALTER TABLE `membership_plan_translation` DROP FOREIGN KEY `FK_83FBC1E28F1C4AB1`');
        $this->addSql('DROP TABLE `membership`');
        $this->addSql('DROP TABLE `membership_plan`');
        $this->addSql('DROP TABLE `membership_plan_translation`');
        $this->addSql('ALTER TABLE `user` DROP `event_format`');
    }
}
