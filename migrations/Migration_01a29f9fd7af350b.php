<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29f9fd7af350b extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Tiko purchases';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `tiko_purchase` (`reference` VARCHAR(20) NOT NULL, `tikos` INT NOT NULL, `price` INT NOT NULL, `currency` VARCHAR(3) NOT NULL, `status` VARCHAR(20) NOT NULL, `live` TINYINT(1) NOT NULL, `session_id` VARCHAR(255) DEFAULT NULL, `payment_id` VARCHAR(255) DEFAULT NULL, `paid_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_69B8B9D802C7E186` ON `tiko_purchase` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_FD1022071F629AE9` ON `tiko_purchase` (`status`, `created_at`)');
        $this->addSql('CREATE INDEX `IDX_8A7C8803FB0FBD50` ON `tiko_purchase` (`user_id`)');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD CONSTRAINT `FK_8A7C8803FB0FBD50` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `tiko_purchase` DROP FOREIGN KEY `FK_8A7C8803FB0FBD50`');
        $this->addSql('DROP TABLE `tiko_purchase`');
    }
}
