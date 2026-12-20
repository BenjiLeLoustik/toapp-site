<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2933bc3af4599 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add establishments (professional pages) and event host';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `establishment` (`status` VARCHAR(20) NOT NULL, `name` VARCHAR(150) NOT NULL, `type` VARCHAR(30) NOT NULL, `tagline` VARCHAR(160) DEFAULT NULL, `description` LONGTEXT DEFAULT NULL, `logo_path` VARCHAR(255) DEFAULT NULL, `cover_path` VARCHAR(255) DEFAULT NULL, `legal_name` VARCHAR(150) NOT NULL, `siret` VARCHAR(14) NOT NULL, `vat_number` VARCHAR(20) DEFAULT NULL, `requester_role` VARCHAR(20) NOT NULL, `proof_path` VARCHAR(255) DEFAULT NULL, `proof_name` VARCHAR(150) DEFAULT NULL, `phone` VARCHAR(30) DEFAULT NULL, `email` VARCHAR(180) DEFAULT NULL, `website` VARCHAR(255) DEFAULT NULL, `instagram` VARCHAR(255) DEFAULT NULL, `facebook` VARCHAR(255) DEFAULT NULL, `address` VARCHAR(150) NOT NULL, `postal_code` VARCHAR(12) NOT NULL, `region` VARCHAR(150) DEFAULT NULL, `latitude` DOUBLE PRECISION DEFAULT NULL, `longitude` DOUBLE PRECISION DEFAULT NULL, `capacity` INT DEFAULT NULL, `price_level` SMALLINT DEFAULT NULL, `amenities` JSON NOT NULL, `hours_note` VARCHAR(255) DEFAULT NULL, `currency` VARCHAR(3) NOT NULL, `review_note` LONGTEXT DEFAULT NULL, `reviewed_at` DATETIME DEFAULT NULL, `submitted_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `slug` VARCHAR(150) NOT NULL, `owner_id` INT NOT NULL, `city_id` INT NOT NULL, `reviewed_by_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_77E16BDE72F87CA7` ON `establishment` (`slug`)');
        $this->addSql('CREATE INDEX `IDX_C965FA8E92CAB876` ON `establishment` (`status`)');
        $this->addSql('CREATE INDEX `IDX_6777D8D8C329676B` ON `establishment` (`siret`)');
        $this->addSql('CREATE INDEX `IDX_78CFFF6ADCBE56FF` ON `establishment` (`owner_id`)');
        $this->addSql('CREATE INDEX `IDX_90E8402FCB4D6E54` ON `establishment` (`city_id`)');
        $this->addSql('CREATE INDEX `IDX_D2FAF23785B39CC7` ON `establishment` (`reviewed_by_id`)');
        $this->addSql('CREATE TABLE `establishment_hour` (`day` SMALLINT NOT NULL, `opens_at` VARCHAR(5) NOT NULL, `closes_at` VARCHAR(5) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `establishment_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_50D3440D7B30411C` ON `establishment_hour` (`establishment_id`)');
        $this->addSql('CREATE TABLE `establishment_photo` (`path` VARCHAR(255) NOT NULL, `caption` VARCHAR(150) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `establishment_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_E463492E4FB6367D` ON `establishment_photo` (`establishment_id`)');
        $this->addSql('CREATE TABLE `establishment_price` (`section` VARCHAR(80) DEFAULT NULL, `name` VARCHAR(100) NOT NULL, `description` VARCHAR(200) DEFAULT NULL, `price` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `establishment_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_D26ABC25ED98D55E` ON `establishment_price` (`establishment_id`)');
        $this->addSql('ALTER TABLE `event` ADD `establishment_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_D4FB74F2F414DD6F` ON `event` (`establishment_id`)');
        $this->addSql('ALTER TABLE `establishment` ADD CONSTRAINT `FK_78CFFF6ADCBE56FF` FOREIGN KEY (`owner_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `establishment` ADD CONSTRAINT `FK_90E8402FCB4D6E54` FOREIGN KEY (`city_id`) REFERENCES `city` (`id`)');
        $this->addSql('ALTER TABLE `establishment` ADD CONSTRAINT `FK_D2FAF23785B39CC7` FOREIGN KEY (`reviewed_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `establishment_hour` ADD CONSTRAINT `FK_50D3440D7B30411C` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `establishment_photo` ADD CONSTRAINT `FK_E463492E4FB6367D` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `establishment_price` ADD CONSTRAINT `FK_D26ABC25ED98D55E` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event` ADD CONSTRAINT `FK_D4FB74F2F414DD6F` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` DROP FOREIGN KEY `FK_D4FB74F2F414DD6F`');
        $this->addSql('ALTER TABLE `establishment` DROP FOREIGN KEY `FK_78CFFF6ADCBE56FF`');
        $this->addSql('ALTER TABLE `establishment` DROP FOREIGN KEY `FK_90E8402FCB4D6E54`');
        $this->addSql('ALTER TABLE `establishment` DROP FOREIGN KEY `FK_D2FAF23785B39CC7`');
        $this->addSql('ALTER TABLE `establishment_hour` DROP FOREIGN KEY `FK_50D3440D7B30411C`');
        $this->addSql('ALTER TABLE `establishment_photo` DROP FOREIGN KEY `FK_E463492E4FB6367D`');
        $this->addSql('ALTER TABLE `establishment_price` DROP FOREIGN KEY `FK_D26ABC25ED98D55E`');
        $this->addSql('DROP TABLE `establishment`');
        $this->addSql('DROP TABLE `establishment_hour`');
        $this->addSql('DROP TABLE `establishment_photo`');
        $this->addSql('DROP TABLE `establishment_price`');
        $this->addSql('DROP INDEX `IDX_D4FB74F2F414DD6F` ON `event`');
        $this->addSql('ALTER TABLE `event` DROP `establishment_id`');
    }
}
