<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2a1ba7f64cf76 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Tiko withdrawals';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `payout_account` (`live` TINYINT(1) NOT NULL, `account_id` VARCHAR(255) NOT NULL, `submitted` TINYINT(1) NOT NULL, `ready` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_AF4FE415D3E1FD0E` ON `payout_account` (`user_id`, `live`)');
        $this->addSql('CREATE TABLE `tiko_withdrawal` (`reference` VARCHAR(20) NOT NULL, `tikos` INT NOT NULL, `fee` INT NOT NULL, `currency` VARCHAR(3) NOT NULL, `status` VARCHAR(20) NOT NULL, `live` TINYINT(1) NOT NULL, `account_id` VARCHAR(255) NOT NULL, `transfer_id` VARCHAR(255) DEFAULT NULL, `note` VARCHAR(1000) DEFAULT NULL, `decided_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT NOT NULL, `decided_by_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_9CD2F62B0F913376` ON `tiko_withdrawal` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_5C6E0E3EB26D7F42` ON `tiko_withdrawal` (`status`)');
        $this->addSql('CREATE INDEX `IDX_63F43591F0C3B142` ON `tiko_withdrawal` (`user_id`)');
        $this->addSql('CREATE INDEX `IDX_4CABC8186BF0D200` ON `tiko_withdrawal` (`decided_by_id`)');
        $this->addSql('ALTER TABLE `shop_settings` ADD `withdrawals_open` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `shop_settings` ADD `withdrawal_minimum` INT NOT NULL');
        $this->addSql('ALTER TABLE `shop_settings` ADD `withdrawal_fee` INT NOT NULL');
        $this->addSql('UPDATE `shop_settings` SET `withdrawal_minimum` = 1000');
        $this->addSql('ALTER TABLE `payout_account` ADD CONSTRAINT `FK_70432A00D19F1878` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `tiko_withdrawal` ADD CONSTRAINT `FK_63F43591F0C3B142` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `tiko_withdrawal` ADD CONSTRAINT `FK_4CABC8186BF0D200` FOREIGN KEY (`decided_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `payout_account` DROP FOREIGN KEY `FK_70432A00D19F1878`');
        $this->addSql('ALTER TABLE `tiko_withdrawal` DROP FOREIGN KEY `FK_63F43591F0C3B142`');
        $this->addSql('ALTER TABLE `tiko_withdrawal` DROP FOREIGN KEY `FK_4CABC8186BF0D200`');
        $this->addSql('DROP TABLE `payout_account`');
        $this->addSql('DROP TABLE `tiko_withdrawal`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `withdrawals_open`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `withdrawal_minimum`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `withdrawal_fee`');
    }
}
