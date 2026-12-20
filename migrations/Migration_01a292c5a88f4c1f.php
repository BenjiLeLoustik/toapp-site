<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a292c5a88f4c1f extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add event memories: posts, media, comments, reactions and reports';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `memory_comment` (`content` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `post_id` INT NOT NULL, `media_id` INT DEFAULT NULL, `author_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_A8D4B0E7648E0A09` ON `memory_comment` (`post_id`, `media_id`, `created_at`)');
        $this->addSql('CREATE INDEX `IDX_A6D8A07171EC6335` ON `memory_comment` (`media_id`)');
        $this->addSql('CREATE INDEX `IDX_C346F22783F895F8` ON `memory_comment` (`author_id`)');
        $this->addSql('CREATE TABLE `memory_media` (`type` VARCHAR(10) NOT NULL, `path` VARCHAR(255) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `post_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_2E97DA307E1FA979` ON `memory_media` (`post_id`)');
        $this->addSql('CREATE TABLE `memory_post` (`content` LONGTEXT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT NOT NULL, `author_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_2812188DC86A537F` ON `memory_post` (`event_id`, `created_at`)');
        $this->addSql('CREATE INDEX `IDX_2BB79BF1C6AA510B` ON `memory_post` (`author_id`)');
        $this->addSql('CREATE TABLE `memory_reaction` (`target` VARCHAR(30) NOT NULL, `type` VARCHAR(10) NOT NULL, `created_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `user_id` INT NOT NULL, `post_id` INT DEFAULT NULL, `media_id` INT DEFAULT NULL, `comment_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_0AAC65DB079828F4` ON `memory_reaction` (`user_id`, `target`)');
        $this->addSql('CREATE INDEX `IDX_FA1B527195998C9A` ON `memory_reaction` (`target`)');
        $this->addSql('CREATE INDEX `IDX_AF36F849185530E1` ON `memory_reaction` (`post_id`)');
        $this->addSql('CREATE INDEX `IDX_2D386E806BF753B3` ON `memory_reaction` (`media_id`)');
        $this->addSql('CREATE INDEX `IDX_F0A47CA0EB98BBA9` ON `memory_reaction` (`comment_id`)');
        $this->addSql('ALTER TABLE `event` ADD `memories_enabled` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `memory_content` LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `memory_url` VARCHAR(200) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `about_memory` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `memory_post_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `memory_comment_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_47805A1A68310C34` ON `user_report` (`memory_post_id`)');
        $this->addSql('CREATE INDEX `IDX_3D5FADB234018068` ON `user_report` (`memory_comment_id`)');
        $this->addSql('ALTER TABLE `memory_comment` ADD CONSTRAINT `FK_C71A4730E7FB3D92` FOREIGN KEY (`post_id`) REFERENCES `memory_post` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_comment` ADD CONSTRAINT `FK_A6D8A07171EC6335` FOREIGN KEY (`media_id`) REFERENCES `memory_media` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_comment` ADD CONSTRAINT `FK_C346F22783F895F8` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_media` ADD CONSTRAINT `FK_2E97DA307E1FA979` FOREIGN KEY (`post_id`) REFERENCES `memory_post` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_post` ADD CONSTRAINT `FK_6B1ECDB56A8BD7DA` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_post` ADD CONSTRAINT `FK_2BB79BF1C6AA510B` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_reaction` ADD CONSTRAINT `FK_2C188D52D74583B7` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_reaction` ADD CONSTRAINT `FK_AF36F849185530E1` FOREIGN KEY (`post_id`) REFERENCES `memory_post` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_reaction` ADD CONSTRAINT `FK_2D386E806BF753B3` FOREIGN KEY (`media_id`) REFERENCES `memory_media` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `memory_reaction` ADD CONSTRAINT `FK_F0A47CA0EB98BBA9` FOREIGN KEY (`comment_id`) REFERENCES `memory_comment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_47805A1A68310C34` FOREIGN KEY (`memory_post_id`) REFERENCES `memory_post` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_3D5FADB234018068` FOREIGN KEY (`memory_comment_id`) REFERENCES `memory_comment` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_47805A1A68310C34`');
        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_3D5FADB234018068`');
        $this->addSql('ALTER TABLE `memory_comment` DROP FOREIGN KEY `FK_C71A4730E7FB3D92`');
        $this->addSql('ALTER TABLE `memory_comment` DROP FOREIGN KEY `FK_A6D8A07171EC6335`');
        $this->addSql('ALTER TABLE `memory_comment` DROP FOREIGN KEY `FK_C346F22783F895F8`');
        $this->addSql('ALTER TABLE `memory_media` DROP FOREIGN KEY `FK_2E97DA307E1FA979`');
        $this->addSql('ALTER TABLE `memory_post` DROP FOREIGN KEY `FK_6B1ECDB56A8BD7DA`');
        $this->addSql('ALTER TABLE `memory_post` DROP FOREIGN KEY `FK_2BB79BF1C6AA510B`');
        $this->addSql('ALTER TABLE `memory_reaction` DROP FOREIGN KEY `FK_2C188D52D74583B7`');
        $this->addSql('ALTER TABLE `memory_reaction` DROP FOREIGN KEY `FK_AF36F849185530E1`');
        $this->addSql('ALTER TABLE `memory_reaction` DROP FOREIGN KEY `FK_2D386E806BF753B3`');
        $this->addSql('ALTER TABLE `memory_reaction` DROP FOREIGN KEY `FK_F0A47CA0EB98BBA9`');
        $this->addSql('DROP TABLE `memory_comment`');
        $this->addSql('DROP TABLE `memory_media`');
        $this->addSql('DROP TABLE `memory_post`');
        $this->addSql('DROP TABLE `memory_reaction`');
        $this->addSql('ALTER TABLE `event` DROP `memories_enabled`');
        $this->addSql('DROP INDEX `IDX_47805A1A68310C34` ON `user_report`');
        $this->addSql('DROP INDEX `IDX_3D5FADB234018068` ON `user_report`');
        $this->addSql('ALTER TABLE `user_report` DROP `memory_content`');
        $this->addSql('ALTER TABLE `user_report` DROP `memory_url`');
        $this->addSql('ALTER TABLE `user_report` DROP `about_memory`');
        $this->addSql('ALTER TABLE `user_report` DROP `memory_post_id`');
        $this->addSql('ALTER TABLE `user_report` DROP `memory_comment_id`');
    }
}
