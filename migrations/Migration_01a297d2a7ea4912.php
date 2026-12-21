<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a297d2a7ea4912 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add service providers';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `provider` (`internal` TINYINT(1) NOT NULL, `status` VARCHAR(20) NOT NULL, `name` VARCHAR(150) NOT NULL, `tagline` VARCHAR(160) DEFAULT NULL, `description` LONGTEXT DEFAULT NULL, `logo_path` VARCHAR(255) DEFAULT NULL, `cover_path` VARCHAR(255) DEFAULT NULL, `legal_name` VARCHAR(150) NOT NULL, `siret` VARCHAR(14) NOT NULL, `vat_number` VARCHAR(20) DEFAULT NULL, `requester_role` VARCHAR(20) DEFAULT NULL, `proof_path` VARCHAR(255) DEFAULT NULL, `proof_name` VARCHAR(150) DEFAULT NULL, `phone` VARCHAR(30) DEFAULT NULL, `email` VARCHAR(180) DEFAULT NULL, `website` VARCHAR(255) DEFAULT NULL, `instagram` VARCHAR(255) DEFAULT NULL, `facebook` VARCHAR(255) DEFAULT NULL, `address` VARCHAR(150) NOT NULL, `postal_code` VARCHAR(12) NOT NULL, `region` VARCHAR(150) DEFAULT NULL, `latitude` DOUBLE PRECISION DEFAULT NULL, `longitude` DOUBLE PRECISION DEFAULT NULL, `radius` SMALLINT NOT NULL, `capacity` SMALLINT NOT NULL, `currency` VARCHAR(3) NOT NULL, `review_note` LONGTEXT DEFAULT NULL, `reviewed_at` DATETIME DEFAULT NULL, `submitted_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `slug` VARCHAR(150) NOT NULL, `owner_id` INT NOT NULL, `city_id` INT NOT NULL, `reviewed_by_id` INT DEFAULT NULL, `created_by_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_33FB201F3799BAC3` ON `provider` (`slug`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_A63095F7D8D4F88F` ON `provider` (`owner_id`)');
        $this->addSql('CREATE INDEX `IDX_0E7AA3D78B88E6CB` ON `provider` (`status`)');
        $this->addSql('CREATE INDEX `IDX_2D7F7C8A05B5DD10` ON `provider` (`latitude`, `longitude`)');
        $this->addSql('CREATE INDEX `IDX_363B734C4332FEF2` ON `provider` (`city_id`)');
        $this->addSql('CREATE INDEX `IDX_3F5637E63D0C8EE6` ON `provider` (`reviewed_by_id`)');
        $this->addSql('CREATE INDEX `IDX_79B2DCBB0C0BC0B2` ON `provider` (`created_by_id`)');
        $this->addSql('CREATE TABLE `provider_category` (`icon` VARCHAR(50) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_D9112092CBD580FA` ON `provider_category` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `provider_category_translation` (`name` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_A459F377A3682796` ON `provider_category_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `provider_photo` (`path` VARCHAR(255) NOT NULL, `caption` VARCHAR(150) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `provider_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_E86A783A1447E55F` ON `provider_photo` (`provider_id`)');
        $this->addSql('CREATE TABLE `provider_price` (`section` VARCHAR(80) DEFAULT NULL, `name` VARCHAR(100) NOT NULL, `description` VARCHAR(200) DEFAULT NULL, `price` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `provider_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_ABA0AE8621A8F775` ON `provider_price` (`provider_id`)');
        $this->addSql('CREATE TABLE `provider_category_link` (`provider_id` INT NOT NULL, `category_id` INT NOT NULL, PRIMARY KEY (`provider_id`, `category_id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_06E7AD6BF4C3888E` ON `provider_category_link` (`category_id`)');
        $this->addSql('ALTER TABLE `provider` ADD CONSTRAINT `FK_A63095F7D8D4F88F` FOREIGN KEY (`owner_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider` ADD CONSTRAINT `FK_363B734C4332FEF2` FOREIGN KEY (`city_id`) REFERENCES `city` (`id`)');
        $this->addSql('ALTER TABLE `provider` ADD CONSTRAINT `FK_3F5637E63D0C8EE6` FOREIGN KEY (`reviewed_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `provider` ADD CONSTRAINT `FK_79B2DCBB0C0BC0B2` FOREIGN KEY (`created_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `provider_category_translation` ADD CONSTRAINT `FK_0958D1FD0A962D04` FOREIGN KEY (`translatable_id`) REFERENCES `provider_category` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider_photo` ADD CONSTRAINT `FK_E86A783A1447E55F` FOREIGN KEY (`provider_id`) REFERENCES `provider` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider_price` ADD CONSTRAINT `FK_ABA0AE8621A8F775` FOREIGN KEY (`provider_id`) REFERENCES `provider` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider_category_link` ADD CONSTRAINT `FK_17D276D90CDAF584` FOREIGN KEY (`provider_id`) REFERENCES `provider` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `provider_category_link` ADD CONSTRAINT `FK_06E7AD6BF4C3888E` FOREIGN KEY (`category_id`) REFERENCES `provider_category` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `provider` DROP FOREIGN KEY `FK_A63095F7D8D4F88F`');
        $this->addSql('ALTER TABLE `provider` DROP FOREIGN KEY `FK_363B734C4332FEF2`');
        $this->addSql('ALTER TABLE `provider` DROP FOREIGN KEY `FK_3F5637E63D0C8EE6`');
        $this->addSql('ALTER TABLE `provider` DROP FOREIGN KEY `FK_79B2DCBB0C0BC0B2`');
        $this->addSql('ALTER TABLE `provider_category_translation` DROP FOREIGN KEY `FK_0958D1FD0A962D04`');
        $this->addSql('ALTER TABLE `provider_photo` DROP FOREIGN KEY `FK_E86A783A1447E55F`');
        $this->addSql('ALTER TABLE `provider_price` DROP FOREIGN KEY `FK_ABA0AE8621A8F775`');
        $this->addSql('ALTER TABLE `provider_category_link` DROP FOREIGN KEY `FK_17D276D90CDAF584`');
        $this->addSql('ALTER TABLE `provider_category_link` DROP FOREIGN KEY `FK_06E7AD6BF4C3888E`');
        $this->addSql('DROP TABLE `provider`');
        $this->addSql('DROP TABLE `provider_category`');
        $this->addSql('DROP TABLE `provider_category_translation`');
        $this->addSql('DROP TABLE `provider_photo`');
        $this->addSql('DROP TABLE `provider_price`');
        $this->addSql('DROP TABLE `provider_category_link`');
    }
}
