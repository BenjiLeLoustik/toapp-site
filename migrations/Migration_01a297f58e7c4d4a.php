<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a297f58e7c4d4a extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add service request negotiation and provider reviews';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `provider_review` (`rating` SMALLINT NOT NULL, `comment` LONGTEXT DEFAULT NULL, `reply` LONGTEXT DEFAULT NULL, `replied_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `provider_id` INT NOT NULL, `author_id` INT NOT NULL, `request_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_CDB26022338BAE90` ON `provider_review` (`request_id`)');
        $this->addSql('CREATE INDEX `IDX_98EA3BE084946492` ON `provider_review` (`provider_id`)');
        $this->addSql('CREATE INDEX `IDX_DFE03354612A8237` ON `provider_review` (`author_id`)');
        $this->addSql('ALTER TABLE `service_request` ADD `price` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `service_request` ADD `currency` VARCHAR(3) NOT NULL');
        $this->addSql('ALTER TABLE `service_request` ADD `offered_by` VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE `service_request` ADD `organizer_seen` INT NOT NULL');
        $this->addSql('ALTER TABLE `service_request` ADD `provider_seen` INT NOT NULL');
        $this->addSql('ALTER TABLE `service_request` ADD `review_requested_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `service_request_entry` ADD `party` VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE `service_request_entry` ADD `amount` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `provider_review` ADD CONSTRAINT `FK_98EA3BE084946492` FOREIGN KEY (`provider_id`) REFERENCES `provider` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider_review` ADD CONSTRAINT `FK_DFE03354612A8237` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider_review` ADD CONSTRAINT `FK_CDB26022338BAE90` FOREIGN KEY (`request_id`) REFERENCES `service_request` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `provider_review` DROP FOREIGN KEY `FK_98EA3BE084946492`');
        $this->addSql('ALTER TABLE `provider_review` DROP FOREIGN KEY `FK_DFE03354612A8237`');
        $this->addSql('ALTER TABLE `provider_review` DROP FOREIGN KEY `FK_CDB26022338BAE90`');
        $this->addSql('DROP TABLE `provider_review`');
        $this->addSql('ALTER TABLE `service_request` DROP `price`');
        $this->addSql('ALTER TABLE `service_request` DROP `currency`');
        $this->addSql('ALTER TABLE `service_request` DROP `offered_by`');
        $this->addSql('ALTER TABLE `service_request` DROP `organizer_seen`');
        $this->addSql('ALTER TABLE `service_request` DROP `provider_seen`');
        $this->addSql('ALTER TABLE `service_request` DROP `review_requested_at`');
        $this->addSql('ALTER TABLE `service_request_entry` DROP `party`');
        $this->addSql('ALTER TABLE `service_request_entry` DROP `amount`');
    }
}
