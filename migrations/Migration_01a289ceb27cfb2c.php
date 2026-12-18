<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a289ceb27cfb2c extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add newsletter subscriber city and weekly digest date';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `newsletter_subscriber` ADD `digest_sent_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `newsletter_subscriber` ADD `locality_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_38BFBEDD8D08F250` ON `newsletter_subscriber` (`unsubscribed_at`, `digest_sent_at`)');
        $this->addSql('CREATE INDEX `IDX_236F08CA9CCD7516` ON `newsletter_subscriber` (`locality_id`)');
        $this->addSql('ALTER TABLE `newsletter_subscriber` ADD CONSTRAINT `FK_236F08CA9CCD7516` FOREIGN KEY (`locality_id`) REFERENCES `locality` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `newsletter_subscriber` DROP FOREIGN KEY `FK_236F08CA9CCD7516`');
        $this->addSql('DROP INDEX `IDX_38BFBEDD8D08F250` ON `newsletter_subscriber`');
        $this->addSql('DROP INDEX `IDX_236F08CA9CCD7516` ON `newsletter_subscriber`');
        $this->addSql('ALTER TABLE `newsletter_subscriber` DROP `digest_sent_at`');
        $this->addSql('ALTER TABLE `newsletter_subscriber` DROP `locality_id`');
    }
}
