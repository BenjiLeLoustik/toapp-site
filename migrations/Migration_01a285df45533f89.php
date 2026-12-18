<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a285df45533f89 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rate the organizer and the participants of an event';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event_reservation` ADD `review_requested_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `user_vote` ADD `rating` SMALLINT DEFAULT NULL');
        $this->addSql('ALTER TABLE `user_vote` ADD `event_id` INT DEFAULT NULL');
        $this->addSql("UPDATE `user_vote` SET `rating` = IF(`positive` = 1, 5, 1) WHERE `type` = 'trust'");
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_78D5FE84898EAE6B` ON `user_vote` (`author_id`, `target_id`, `type`, `event_id`)');
        $this->addSql('CREATE INDEX `IDX_8F56CA64F9A84484` ON `user_vote` (`event_id`)');
        $this->addSql('DROP INDEX `UNIQ_3DEB9C24B343B1BD` ON `user_vote`');
        $this->addSql('ALTER TABLE `user_vote` DROP `positive`');
        $this->addSql('ALTER TABLE `user_vote` ADD CONSTRAINT `FK_8F56CA64F9A84484` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `user_vote` DROP FOREIGN KEY `FK_8F56CA64F9A84484`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `review_requested_at`');
        $this->addSql('ALTER TABLE `user_vote` ADD `positive` TINYINT(1) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3DEB9C24B343B1BD` ON `user_vote` (`author_id`, `target_id`, `type`)');
        $this->addSql('DROP INDEX `UNIQ_78D5FE84898EAE6B` ON `user_vote`');
        $this->addSql('DROP INDEX `IDX_8F56CA64F9A84484` ON `user_vote`');
        $this->addSql('ALTER TABLE `user_vote` DROP `rating`');
        $this->addSql('ALTER TABLE `user_vote` DROP `event_id`');
    }
}
