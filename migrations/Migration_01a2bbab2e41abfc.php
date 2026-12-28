<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2bbab2e41abfc extends AbstractMigration
{
    private const OFFERS = [[1, 200], [3, 500], [7, 1000], [30, 3000]];

    public function getDescription(): string
    {
        return 'Add recurring events, promo codes, event teams and paid boosts';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `boost_offer` (`days` SMALLINT NOT NULL, `price` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `position` SMALLINT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `event_boost` (`event_title` VARCHAR(255) NOT NULL, `reference` VARCHAR(20) NOT NULL, `days` SMALLINT NOT NULL, `amount` INT NOT NULL, `starts_at` DATETIME NOT NULL, `ends_at` DATETIME NOT NULL, `refunded_amount` INT NOT NULL, `stopped_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT DEFAULT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_77907F3BCBBB853C` ON `event_boost` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_75D9D476B3F76405` ON `event_boost` (`event_id`)');
        $this->addSql('CREATE INDEX `IDX_536E0F583D088442` ON `event_boost` (`user_id`)');
        $this->addSql('CREATE TABLE `event_collaborator` (`email` VARCHAR(180) NOT NULL, `role` VARCHAR(20) NOT NULL, `all_dates` TINYINT(1) NOT NULL, `token` VARCHAR(64) NOT NULL, `accepted_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT NOT NULL, `user_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_C9F9EF4D25741C63` ON `event_collaborator` (`event_id`, `email`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_16C457883D6F85D2` ON `event_collaborator` (`token`)');
        $this->addSql('CREATE INDEX `IDX_1E1DE7DC867748EC` ON `event_collaborator` (`user_id`)');
        $this->addSql('CREATE TABLE `event_promo_code` (`code` VARCHAR(20) NOT NULL, `type` VARCHAR(10) NOT NULL, `value` INT NOT NULL, `currency` VARCHAR(3) NOT NULL, `expires_at` DATETIME DEFAULT NULL, `max_uses` INT DEFAULT NULL, `all_dates` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `event_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_16F40DAC790856FD` ON `event_promo_code` (`event_id`, `code`)');
        $this->addSql('CREATE TABLE `event_series` (`frequency` VARCHAR(20) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('ALTER TABLE `event` ADD `boosted_until` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `event` ADD `series_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_1E0A1AA7BE64628D` ON `event` (`series_id`)');
        $this->addSql('ALTER TABLE `event_reservation` ADD `promo_label` VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `discount_rate` SMALLINT DEFAULT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `discount_amount` INT NOT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `discount` INT NOT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `promo_code_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_C4BA299DF455F037` ON `event_reservation` (`promo_code_id`)');
        $this->addSql('ALTER TABLE `shop_settings` ADD `boosts_open` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `event_boost` ADD CONSTRAINT `FK_75D9D476B3F76405` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_boost` ADD CONSTRAINT `FK_536E0F583D088442` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_collaborator` ADD CONSTRAINT `FK_94B178605E921E43` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_collaborator` ADD CONSTRAINT `FK_1E1DE7DC867748EC` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_promo_code` ADD CONSTRAINT `FK_74A70AAABAD27148` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event` ADD CONSTRAINT `FK_1E0A1AA7BE64628D` FOREIGN KEY (`series_id`) REFERENCES `event_series` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD CONSTRAINT `FK_C4BA299DF455F037` FOREIGN KEY (`promo_code_id`) REFERENCES `event_promo_code` (`id`) ON DELETE SET NULL');

        foreach (self::OFFERS as $position => [$days, $price]) {
            $this->addSql('INSERT INTO `boost_offer` (`days`, `price`, `created_at`, `enabled`, `position`) VALUES (?, ?, NOW(), 1, ?)', [$days, $price, $position]);
        }
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` DROP FOREIGN KEY `FK_1E0A1AA7BE64628D`');
        $this->addSql('ALTER TABLE `event_reservation` DROP FOREIGN KEY `FK_C4BA299DF455F037`');
        $this->addSql('ALTER TABLE `event_boost` DROP FOREIGN KEY `FK_75D9D476B3F76405`');
        $this->addSql('ALTER TABLE `event_boost` DROP FOREIGN KEY `FK_536E0F583D088442`');
        $this->addSql('ALTER TABLE `event_collaborator` DROP FOREIGN KEY `FK_94B178605E921E43`');
        $this->addSql('ALTER TABLE `event_collaborator` DROP FOREIGN KEY `FK_1E1DE7DC867748EC`');
        $this->addSql('ALTER TABLE `event_promo_code` DROP FOREIGN KEY `FK_74A70AAABAD27148`');
        $this->addSql('DROP TABLE `boost_offer`');
        $this->addSql('DROP TABLE `event_boost`');
        $this->addSql('DROP TABLE `event_collaborator`');
        $this->addSql('DROP TABLE `event_promo_code`');
        $this->addSql('DROP TABLE `event_series`');
        $this->addSql('DROP INDEX `IDX_1E0A1AA7BE64628D` ON `event`');
        $this->addSql('ALTER TABLE `event` DROP `boosted_until`');
        $this->addSql('ALTER TABLE `event` DROP `series_id`');
        $this->addSql('DROP INDEX `IDX_C4BA299DF455F037` ON `event_reservation`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `promo_label`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `discount_rate`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `discount_amount`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `discount`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `promo_code_id`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `boosts_open`');
    }
}
