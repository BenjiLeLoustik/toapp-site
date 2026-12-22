<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29e1f627459b6 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add wallets and wallet transactions';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `wallet` (`balance` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_F60ED11689F25626` ON `wallet` (`user_id`)');
        $this->addSql('CREATE TABLE `wallet_transaction` (`reference` VARCHAR(20) NOT NULL, `type` VARCHAR(20) NOT NULL, `amount` INT NOT NULL, `balance_after` INT NOT NULL, `reason` VARCHAR(255) DEFAULT NULL, `created_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `wallet_id` INT NOT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_07C0958E82A99AD1` ON `wallet_transaction` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_844721E0A5D72D14` ON `wallet_transaction` (`wallet_id`)');
        $this->addSql('CREATE INDEX `IDX_E2D7C807463830D6` ON `wallet_transaction` (`author_id`)');
        $this->addSql('ALTER TABLE `wallet` ADD CONSTRAINT `FK_F60ED11689F25626` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `wallet_transaction` ADD CONSTRAINT `FK_844721E0A5D72D14` FOREIGN KEY (`wallet_id`) REFERENCES `wallet` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `wallet_transaction` ADD CONSTRAINT `FK_E2D7C807463830D6` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `wallet` DROP FOREIGN KEY `FK_F60ED11689F25626`');
        $this->addSql('ALTER TABLE `wallet_transaction` DROP FOREIGN KEY `FK_844721E0A5D72D14`');
        $this->addSql('ALTER TABLE `wallet_transaction` DROP FOREIGN KEY `FK_E2D7C807463830D6`');
        $this->addSql('DROP TABLE `wallet`');
        $this->addSql('DROP TABLE `wallet_transaction`');
    }
}
