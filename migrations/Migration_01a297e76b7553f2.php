<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a297e76b7553f2 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add event provider needs and service requests';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `service_request` (`reference` VARCHAR(8) NOT NULL, `event_title` VARCHAR(150) NOT NULL, `provider_name` VARCHAR(150) NOT NULL, `status` VARCHAR(20) NOT NULL, `starts_at` DATETIME NOT NULL, `ends_at` DATETIME NOT NULL, `decided_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT DEFAULT NULL, `provider_id` INT DEFAULT NULL, `organizer_id` INT DEFAULT NULL, `category_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_5F774D986CE0A652` ON `service_request` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_C035459844624EED` ON `service_request` (`status`, `starts_at`)');
        $this->addSql('CREATE INDEX `IDX_CC58C81B2CBB9DD6` ON `service_request` (`event_id`)');
        $this->addSql('CREATE INDEX `IDX_00ACCBEFED5DA15E` ON `service_request` (`provider_id`)');
        $this->addSql('CREATE INDEX `IDX_BABAEEE9FFA3D67C` ON `service_request` (`organizer_id`)');
        $this->addSql('CREATE INDEX `IDX_B56925955E44D21C` ON `service_request` (`category_id`)');
        $this->addSql('CREATE TABLE `service_request_entry` (`type` VARCHAR(30) NOT NULL, `content` LONGTEXT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `request_id` INT NOT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_AD0D50422097138B` ON `service_request_entry` (`request_id`)');
        $this->addSql('CREATE INDEX `IDX_F87787AA70ED171D` ON `service_request_entry` (`author_id`)');
        $this->addSql('CREATE TABLE `event_provider_need` (`event_id` INT NOT NULL, `category_id` INT NOT NULL, PRIMARY KEY (`event_id`, `category_id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_711CD313BAC43F76` ON `event_provider_need` (`category_id`)');
        $this->addSql('ALTER TABLE `service_request` ADD CONSTRAINT `FK_CC58C81B2CBB9DD6` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `service_request` ADD CONSTRAINT `FK_00ACCBEFED5DA15E` FOREIGN KEY (`provider_id`) REFERENCES `provider` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `service_request` ADD CONSTRAINT `FK_BABAEEE9FFA3D67C` FOREIGN KEY (`organizer_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `service_request` ADD CONSTRAINT `FK_B56925955E44D21C` FOREIGN KEY (`category_id`) REFERENCES `provider_category` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `service_request_entry` ADD CONSTRAINT `FK_AD0D50422097138B` FOREIGN KEY (`request_id`) REFERENCES `service_request` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `service_request_entry` ADD CONSTRAINT `FK_F87787AA70ED171D` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_provider_need` ADD CONSTRAINT `FK_8B306CFEDD605C39` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_provider_need` ADD CONSTRAINT `FK_711CD313BAC43F76` FOREIGN KEY (`category_id`) REFERENCES `provider_category` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `service_request` DROP FOREIGN KEY `FK_CC58C81B2CBB9DD6`');
        $this->addSql('ALTER TABLE `service_request` DROP FOREIGN KEY `FK_00ACCBEFED5DA15E`');
        $this->addSql('ALTER TABLE `service_request` DROP FOREIGN KEY `FK_BABAEEE9FFA3D67C`');
        $this->addSql('ALTER TABLE `service_request` DROP FOREIGN KEY `FK_B56925955E44D21C`');
        $this->addSql('ALTER TABLE `service_request_entry` DROP FOREIGN KEY `FK_AD0D50422097138B`');
        $this->addSql('ALTER TABLE `service_request_entry` DROP FOREIGN KEY `FK_F87787AA70ED171D`');
        $this->addSql('ALTER TABLE `event_provider_need` DROP FOREIGN KEY `FK_8B306CFEDD605C39`');
        $this->addSql('ALTER TABLE `event_provider_need` DROP FOREIGN KEY `FK_711CD313BAC43F76`');
        $this->addSql('DROP TABLE `service_request`');
        $this->addSql('DROP TABLE `service_request_entry`');
        $this->addSql('DROP TABLE `event_provider_need`');
    }
}
