<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2d2c09672712b extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add alerts, public questions, help center, audience statistics and the sales terms page';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `content_stat` (`subject` VARCHAR(20) NOT NULL, `subject_id` INT NOT NULL, `day` DATE NOT NULL, `views` INT NOT NULL, `shares` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3A5B6125B022F301` ON `content_stat` (`subject`, `subject_id`, `day`)');
        $this->addSql('CREATE INDEX `IDX_193AC9C775041DD3` ON `content_stat` (`day`)');
        $this->addSql('CREATE TABLE `event_alert` (`name` VARCHAR(80) NOT NULL, `keywords` VARCHAR(100) DEFAULT NULL, `categories` JSON DEFAULT NULL, `radius` INT NOT NULL, `days` VARCHAR(10) NOT NULL, `moment` VARCHAR(10) DEFAULT NULL, `starts_on` DATE DEFAULT NULL, `ends_on` DATE DEFAULT NULL, `price` VARCHAR(10) DEFAULT NULL, `frequency` VARCHAR(10) NOT NULL, `checked_at` DATETIME NOT NULL, `sent_at` DATETIME DEFAULT NULL, `sent_count` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `user_id` INT NOT NULL, `locality_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_FF072BA3DDC60C24` ON `event_alert` (`enabled`, `frequency`, `checked_at`)');
        $this->addSql('CREATE INDEX `IDX_61B22D588BD48D0D` ON `event_alert` (`user_id`)');
        $this->addSql('CREATE INDEX `IDX_DAF70D9E94135A1E` ON `event_alert` (`locality_id`)');
        $this->addSql('CREATE TABLE `help_article` (`icon` VARCHAR(100) NOT NULL, `featured` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, `category_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_34A295B7B88FE6DC` ON `help_article` (`enabled`, `position`)');
        $this->addSql('CREATE INDEX `IDX_6F9763163BBC51FB` ON `help_article` (`category_id`)');
        $this->addSql('CREATE TABLE `help_article_translation` (`title` VARCHAR(150) NOT NULL, `excerpt` VARCHAR(300) DEFAULT NULL, `content` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `slug` VARCHAR(150) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_512267019BF0AF36` ON `help_article_translation` (`locale`, `slug`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_A5D34F5339CADB01` ON `help_article_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `help_category` (`icon` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_45FCD1B2DB7AD2C7` ON `help_category` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `help_category_translation` (`name` VARCHAR(100) NOT NULL, `description` VARCHAR(255) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `slug` VARCHAR(150) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_585D5F38433EAC9F` ON `help_category_translation` (`locale`, `slug`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_A50CC1744140B831` ON `help_category_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `help_feedback` (`helpful` TINYINT(1) NOT NULL, `comment` VARCHAR(500) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `article_id` INT NOT NULL, `user_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_5EE74593C32660B6` ON `help_feedback` (`created_at`)');
        $this->addSql('CREATE INDEX `IDX_F42124F9997DB30A` ON `help_feedback` (`article_id`)');
        $this->addSql('CREATE INDEX `IDX_3451E1D327898550` ON `help_feedback` (`user_id`)');
        $this->addSql('CREATE TABLE `help_search` (`term` VARCHAR(100) NOT NULL, `searches` INT NOT NULL, `results` INT NOT NULL, `searched_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3CE6522BB99CA9A2` ON `help_search` (`term`)');
        $this->addSql('CREATE TABLE `public_question` (`question` VARCHAR(200) NOT NULL, `answer` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `event_id` INT DEFAULT NULL, `series_id` INT DEFAULT NULL, `establishment_id` INT DEFAULT NULL, `provider_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_2EC22715BCCEE593` ON `public_question` (`event_id`)');
        $this->addSql('CREATE INDEX `IDX_77EBF0D059AE9CF0` ON `public_question` (`series_id`)');
        $this->addSql('CREATE INDEX `IDX_531B3F7413916B7E` ON `public_question` (`establishment_id`)');
        $this->addSql('CREATE INDEX `IDX_A3CED1CDD89F9F38` ON `public_question` (`provider_id`)');
        $this->addSql('ALTER TABLE `event_alert` ADD CONSTRAINT `FK_61B22D588BD48D0D` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_alert` ADD CONSTRAINT `FK_DAF70D9E94135A1E` FOREIGN KEY (`locality_id`) REFERENCES `locality` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `help_article` ADD CONSTRAINT `FK_6F9763163BBC51FB` FOREIGN KEY (`category_id`) REFERENCES `help_category` (`id`)');
        $this->addSql('ALTER TABLE `help_article_translation` ADD CONSTRAINT `FK_0EBA698F6947E5F5` FOREIGN KEY (`translatable_id`) REFERENCES `help_article` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `help_category_translation` ADD CONSTRAINT `FK_F07E6B07BC45262C` FOREIGN KEY (`translatable_id`) REFERENCES `help_category` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `help_feedback` ADD CONSTRAINT `FK_F42124F9997DB30A` FOREIGN KEY (`article_id`) REFERENCES `help_article` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `help_feedback` ADD CONSTRAINT `FK_3451E1D327898550` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `public_question` ADD CONSTRAINT `FK_2EC22715BCCEE593` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `public_question` ADD CONSTRAINT `FK_77EBF0D059AE9CF0` FOREIGN KEY (`series_id`) REFERENCES `event_series` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `public_question` ADD CONSTRAINT `FK_531B3F7413916B7E` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `public_question` ADD CONSTRAINT `FK_A3CED1CDD89F9F38` FOREIGN KEY (`provider_id`) REFERENCES `provider` (`id`) ON DELETE CASCADE');
        $this->addSql("UPDATE `website_page` SET `position` = `position` + 1 WHERE `type` IN ('privacy', 'cookies')");
        $this->addSql("INSERT INTO `website_page` (`type`, `created_at`, `position`, `enabled`) SELECT 'sales-terms', NOW(), `position` + 1, 1 FROM `website_page` WHERE `type` = 'terms'");
        $this->addSql(
            "INSERT INTO `website_page_translation` (`title`, `description`, `content`, `created_at`, `locale`, `translatable_id`) SELECT ?, ?, ?, NOW(), 'fr', `id` FROM `website_page` WHERE `type` = 'sales-terms'",
            [
                'Conditions générales de vente',
                'Les règles de la boutique, des Tikos et des billets.',
                trim((string) file_get_contents(dirname(__DIR__) . '/defaults/pages/sales-terms.md')),
            ],
        );
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event_alert` DROP FOREIGN KEY `FK_61B22D588BD48D0D`');
        $this->addSql('ALTER TABLE `event_alert` DROP FOREIGN KEY `FK_DAF70D9E94135A1E`');
        $this->addSql('ALTER TABLE `help_article` DROP FOREIGN KEY `FK_6F9763163BBC51FB`');
        $this->addSql('ALTER TABLE `help_article_translation` DROP FOREIGN KEY `FK_0EBA698F6947E5F5`');
        $this->addSql('ALTER TABLE `help_category_translation` DROP FOREIGN KEY `FK_F07E6B07BC45262C`');
        $this->addSql('ALTER TABLE `help_feedback` DROP FOREIGN KEY `FK_F42124F9997DB30A`');
        $this->addSql('ALTER TABLE `help_feedback` DROP FOREIGN KEY `FK_3451E1D327898550`');
        $this->addSql('ALTER TABLE `public_question` DROP FOREIGN KEY `FK_2EC22715BCCEE593`');
        $this->addSql('ALTER TABLE `public_question` DROP FOREIGN KEY `FK_77EBF0D059AE9CF0`');
        $this->addSql('ALTER TABLE `public_question` DROP FOREIGN KEY `FK_531B3F7413916B7E`');
        $this->addSql('ALTER TABLE `public_question` DROP FOREIGN KEY `FK_A3CED1CDD89F9F38`');
        $this->addSql("DELETE FROM `website_page` WHERE `type` = 'sales-terms'");
        $this->addSql('DROP TABLE `content_stat`');
        $this->addSql('DROP TABLE `event_alert`');
        $this->addSql('DROP TABLE `help_article`');
        $this->addSql('DROP TABLE `help_article_translation`');
        $this->addSql('DROP TABLE `help_category`');
        $this->addSql('DROP TABLE `help_category_translation`');
        $this->addSql('DROP TABLE `help_feedback`');
        $this->addSql('DROP TABLE `help_search`');
        $this->addSql('DROP TABLE `public_question`');
    }
}
