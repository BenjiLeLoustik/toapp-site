<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27dc7854c2244 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Events';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `event` (`title` VARCHAR(150) NOT NULL, `description` LONGTEXT NOT NULL, `cover_path` VARCHAR(255) DEFAULT NULL, `starts_at` DATETIME NOT NULL, `ends_at` DATETIME NOT NULL, `access` VARCHAR(20) NOT NULL, `status` VARCHAR(20) NOT NULL, `published_at` DATETIME DEFAULT NULL, `capacity` INT DEFAULT NULL, `max_per_reservation` SMALLINT NOT NULL, `minimum_age` SMALLINT DEFAULT NULL, `currency` VARCHAR(3) NOT NULL, `venue_name` VARCHAR(150) DEFAULT NULL, `address` VARCHAR(150) NOT NULL, `postal_code` VARCHAR(12) NOT NULL, `city` VARCHAR(150) NOT NULL, `region` VARCHAR(150) DEFAULT NULL, `country_code` VARCHAR(2) NOT NULL, `latitude` DOUBLE PRECISION DEFAULT NULL, `longitude` DOUBLE PRECISION DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `slug` VARCHAR(150) NOT NULL, `organizer_id` INT NOT NULL, `category_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_AFD1E41F7D56F534` ON `event` (`slug`)');
        $this->addSql('CREATE INDEX `IDX_CCCBCE77497B57C6` ON `event` (`status`, `starts_at`)');
        $this->addSql('CREATE INDEX `IDX_145BADE3D35C4CEE` ON `event` (`latitude`, `longitude`)');
        $this->addSql('CREATE INDEX `IDX_A92D7A75F688A76C` ON `event` (`organizer_id`)');
        $this->addSql('CREATE INDEX `IDX_21033FE5DBBE8076` ON `event` (`category_id`)');
        $this->addSql('CREATE TABLE `event_option` (`name` VARCHAR(80) NOT NULL, `description` VARCHAR(200) DEFAULT NULL, `icon` VARCHAR(50) NOT NULL, `price` INT NOT NULL, `per_participant` TINYINT(1) NOT NULL, `max_quantity` SMALLINT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `event_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_DF26BCA7EC052F38` ON `event_option` (`event_id`)');
        $this->addSql('CREATE TABLE `event_reservation` (`reference` VARCHAR(8) NOT NULL, `status` VARCHAR(20) NOT NULL, `message` LONGTEXT DEFAULT NULL, `total` INT NOT NULL, `currency` VARCHAR(3) NOT NULL, `confirmed_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT NOT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_9B8E39E4F3ACA555` ON `event_reservation` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_E7E88D9681347C47` ON `event_reservation` (`status`)');
        $this->addSql('CREATE INDEX `IDX_29F44ECF8C963499` ON `event_reservation` (`event_id`)');
        $this->addSql('CREATE INDEX `IDX_998840912AB619D0` ON `event_reservation` (`user_id`)');
        $this->addSql('CREATE TABLE `event_reservation_option` (`name` VARCHAR(80) NOT NULL, `quantity` SMALLINT NOT NULL, `unit_price` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `reservation_id` INT NOT NULL, `participant_id` INT DEFAULT NULL, `option_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_F1E09150A7C922E6` ON `event_reservation_option` (`reservation_id`)');
        $this->addSql('CREATE INDEX `IDX_F9D7A684A91E45C0` ON `event_reservation_option` (`participant_id`)');
        $this->addSql('CREATE INDEX `IDX_45BD98C4FAEE2BCC` ON `event_reservation_option` (`option_id`)');
        $this->addSql('CREATE TABLE `event_reservation_participant` (`ticket_name` VARCHAR(100) NOT NULL, `price` INT NOT NULL, `first_name` VARCHAR(100) NOT NULL, `last_name` VARCHAR(100) NOT NULL, `email` VARCHAR(180) NOT NULL, `birth_date` DATE DEFAULT NULL, `token` VARCHAR(32) NOT NULL, `checked_in_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `reservation_id` INT NOT NULL, `ticket_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_A15C8B566A39B3FB` ON `event_reservation_participant` (`token`)');
        $this->addSql('CREATE INDEX `IDX_AA3D385BC7061B9C` ON `event_reservation_participant` (`reservation_id`)');
        $this->addSql('CREATE INDEX `IDX_D1A411A2430B6FEB` ON `event_reservation_participant` (`ticket_id`)');
        $this->addSql('CREATE TABLE `event_ticket` (`name` VARCHAR(100) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `price` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `event_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_211CD6F180ACB888` ON `event_ticket` (`event_id`)');
        $this->addSql('ALTER TABLE `event` ADD CONSTRAINT `FK_A92D7A75F688A76C` FOREIGN KEY (`organizer_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event` ADD CONSTRAINT `FK_21033FE5DBBE8076` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`)');
        $this->addSql('ALTER TABLE `event_option` ADD CONSTRAINT `FK_DF26BCA7EC052F38` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_reservation` ADD CONSTRAINT `FK_29F44ECF8C963499` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_reservation` ADD CONSTRAINT `FK_998840912AB619D0` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_reservation_option` ADD CONSTRAINT `FK_F1E09150A7C922E6` FOREIGN KEY (`reservation_id`) REFERENCES `event_reservation` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_reservation_option` ADD CONSTRAINT `FK_F9D7A684A91E45C0` FOREIGN KEY (`participant_id`) REFERENCES `event_reservation_participant` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_reservation_option` ADD CONSTRAINT `FK_45BD98C4FAEE2BCC` FOREIGN KEY (`option_id`) REFERENCES `event_option` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_reservation_participant` ADD CONSTRAINT `FK_AA3D385BC7061B9C` FOREIGN KEY (`reservation_id`) REFERENCES `event_reservation` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_reservation_participant` ADD CONSTRAINT `FK_D1A411A2430B6FEB` FOREIGN KEY (`ticket_id`) REFERENCES `event_ticket` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_ticket` ADD CONSTRAINT `FK_211CD6F180ACB888` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` DROP FOREIGN KEY `FK_A92D7A75F688A76C`');
        $this->addSql('ALTER TABLE `event` DROP FOREIGN KEY `FK_21033FE5DBBE8076`');
        $this->addSql('ALTER TABLE `event_option` DROP FOREIGN KEY `FK_DF26BCA7EC052F38`');
        $this->addSql('ALTER TABLE `event_reservation` DROP FOREIGN KEY `FK_29F44ECF8C963499`');
        $this->addSql('ALTER TABLE `event_reservation` DROP FOREIGN KEY `FK_998840912AB619D0`');
        $this->addSql('ALTER TABLE `event_reservation_option` DROP FOREIGN KEY `FK_F1E09150A7C922E6`');
        $this->addSql('ALTER TABLE `event_reservation_option` DROP FOREIGN KEY `FK_F9D7A684A91E45C0`');
        $this->addSql('ALTER TABLE `event_reservation_option` DROP FOREIGN KEY `FK_45BD98C4FAEE2BCC`');
        $this->addSql('ALTER TABLE `event_reservation_participant` DROP FOREIGN KEY `FK_AA3D385BC7061B9C`');
        $this->addSql('ALTER TABLE `event_reservation_participant` DROP FOREIGN KEY `FK_D1A411A2430B6FEB`');
        $this->addSql('ALTER TABLE `event_ticket` DROP FOREIGN KEY `FK_211CD6F180ACB888`');
        $this->addSql('DROP TABLE `event`');
        $this->addSql('DROP TABLE `event_option`');
        $this->addSql('DROP TABLE `event_reservation`');
        $this->addSql('DROP TABLE `event_reservation_option`');
        $this->addSql('DROP TABLE `event_reservation_participant`');
        $this->addSql('DROP TABLE `event_ticket`');
    }
}
