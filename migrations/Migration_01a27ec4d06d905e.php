<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27ec4d06d905e extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Translate the articles and block users';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `article_translation` (`title` VARCHAR(150) NOT NULL, `excerpt` VARCHAR(300) NOT NULL, `content` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `slug` VARCHAR(150) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_E2ED9F9BE98138A9` ON `article_translation` (`locale`, `slug`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_EA910D179CC8C793` ON `article_translation` (`translatable_id`, `locale`)');
        $this->addSql('DROP INDEX `UNIQ_CAB266A610FF04D3` ON `article`');
        $this->addSql('ALTER TABLE `article` DROP `title`');
        $this->addSql('ALTER TABLE `article` DROP `excerpt`');
        $this->addSql('ALTER TABLE `article` DROP `content`');
        $this->addSql('ALTER TABLE `article` DROP `slug`');
        $this->addSql('ALTER TABLE `user` ADD `blocked_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `article_translation` ADD CONSTRAINT `FK_FCD060DAF5EE162D` FOREIGN KEY (`translatable_id`) REFERENCES `article` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `article_translation` DROP FOREIGN KEY `FK_FCD060DAF5EE162D`');
        $this->addSql('DROP TABLE `article_translation`');
        $this->addSql('ALTER TABLE `article` ADD `title` VARCHAR(150) NOT NULL');
        $this->addSql('ALTER TABLE `article` ADD `excerpt` VARCHAR(300) NOT NULL');
        $this->addSql('ALTER TABLE `article` ADD `content` LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE `article` ADD `slug` VARCHAR(150) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_CAB266A610FF04D3` ON `article` (`slug`)');
        $this->addSql('ALTER TABLE `user` DROP `blocked_at`');
    }
}
