<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a28423ed21f5aa extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add event invitations, member reports, two-factor login, reminders and account deletion';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `event_invitation` (`email` VARCHAR(180) NOT NULL, `token` VARCHAR(64) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT NOT NULL, `user_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_61D6538B3C70EFBA` ON `event_invitation` (`event_id`, `email`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_1D601499218E5DA3` ON `event_invitation` (`token`)');
        $this->addSql('CREATE INDEX `IDX_1FD2FE4255CE4A29` ON `event_invitation` (`user_id`)');
        $this->addSql('CREATE TABLE `user_report` (`target_name` VARCHAR(201) NOT NULL, `review_comment` LONGTEXT DEFAULT NULL, `about_review` TINYINT(1) NOT NULL, `reason` VARCHAR(20) NOT NULL, `message` LONGTEXT DEFAULT NULL, `status` VARCHAR(20) NOT NULL, `closed_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `target_id` INT DEFAULT NULL, `reporter_id` INT DEFAULT NULL, `review_id` INT DEFAULT NULL, `closed_by_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_869E2BAE71259F00` ON `user_report` (`status`)');
        $this->addSql('CREATE INDEX `IDX_360733C049E507BF` ON `user_report` (`target_id`)');
        $this->addSql('CREATE INDEX `IDX_A362D9B1212C535C` ON `user_report` (`reporter_id`)');
        $this->addSql('CREATE INDEX `IDX_F75CAC7AE3F1C45C` ON `user_report` (`review_id`)');
        $this->addSql('CREATE INDEX `IDX_0A2D2D4CA87622FF` ON `user_report` (`closed_by_id`)');
        $this->addSql('ALTER TABLE `event` ADD `deleted_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `reminded_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `terms_accepted_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `totp_secret` VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `backup_codes` JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `deleted_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `event_invitation` ADD CONSTRAINT `FK_3BE0AEE8843B94E3` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_invitation` ADD CONSTRAINT `FK_1FD2FE4255CE4A29` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_360733C049E507BF` FOREIGN KEY (`target_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_A362D9B1212C535C` FOREIGN KEY (`reporter_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_F75CAC7AE3F1C45C` FOREIGN KEY (`review_id`) REFERENCES `user_vote` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_0A2D2D4CA87622FF` FOREIGN KEY (`closed_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event_invitation` DROP FOREIGN KEY `FK_3BE0AEE8843B94E3`');
        $this->addSql('ALTER TABLE `event_invitation` DROP FOREIGN KEY `FK_1FD2FE4255CE4A29`');
        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_360733C049E507BF`');
        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_A362D9B1212C535C`');
        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_F75CAC7AE3F1C45C`');
        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_0A2D2D4CA87622FF`');
        $this->addSql('DROP TABLE `event_invitation`');
        $this->addSql('DROP TABLE `user_report`');
        $this->addSql('ALTER TABLE `event` DROP `deleted_at`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `reminded_at`');
        $this->addSql('ALTER TABLE `user` DROP `terms_accepted_at`');
        $this->addSql('ALTER TABLE `user` DROP `totp_secret`');
        $this->addSql('ALTER TABLE `user` DROP `backup_codes`');
        $this->addSql('ALTER TABLE `user` DROP `deleted_at`');
    }
}
