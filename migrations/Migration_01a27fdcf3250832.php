<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27fdcf3250832 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Handle the reports of the events';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `event_report` (`event_title` VARCHAR(150) NOT NULL, `email` VARCHAR(180) NOT NULL, `reason` VARCHAR(20) NOT NULL, `message` LONGTEXT DEFAULT NULL, `status` VARCHAR(20) NOT NULL, `decision` VARCHAR(20) DEFAULT NULL, `decided_at` DATETIME DEFAULT NULL, `source_hash` VARCHAR(64) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `event_id` INT DEFAULT NULL, `organizer_id` INT DEFAULT NULL, `reporter_id` INT DEFAULT NULL, `decided_by_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_71E9185FA62D0B32` ON `event_report` (`status`)');
        $this->addSql('CREATE INDEX `IDX_77915DE217C223D7` ON `event_report` (`source_hash`, `created_at`)');
        $this->addSql('CREATE INDEX `IDX_6CCF67CC04D417A2` ON `event_report` (`event_id`)');
        $this->addSql('CREATE INDEX `IDX_A5FF1C5621AABF10` ON `event_report` (`organizer_id`)');
        $this->addSql('CREATE INDEX `IDX_209B3B318C078864` ON `event_report` (`reporter_id`)');
        $this->addSql('CREATE INDEX `IDX_7FA6EB81B81B955A` ON `event_report` (`decided_by_id`)');
        $this->addSql('CREATE TABLE `event_report_message` (`recipient` VARCHAR(20) NOT NULL, `decision` VARCHAR(20) DEFAULT NULL, `content` LONGTEXT NOT NULL, `sent` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `report_id` INT NOT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_B4FEDD8F5CC873FC` ON `event_report_message` (`report_id`)');
        $this->addSql('CREATE INDEX `IDX_7265104CDCD751C4` ON `event_report_message` (`author_id`)');
        $this->addSql('ALTER TABLE `event_report` ADD CONSTRAINT `FK_6CCF67CC04D417A2` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_report` ADD CONSTRAINT `FK_A5FF1C5621AABF10` FOREIGN KEY (`organizer_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_report` ADD CONSTRAINT `FK_209B3B318C078864` FOREIGN KEY (`reporter_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_report` ADD CONSTRAINT `FK_7FA6EB81B81B955A` FOREIGN KEY (`decided_by_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `event_report_message` ADD CONSTRAINT `FK_B4FEDD8F5CC873FC` FOREIGN KEY (`report_id`) REFERENCES `event_report` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `event_report_message` ADD CONSTRAINT `FK_7265104CDCD751C4` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event_report` DROP FOREIGN KEY `FK_6CCF67CC04D417A2`');
        $this->addSql('ALTER TABLE `event_report` DROP FOREIGN KEY `FK_A5FF1C5621AABF10`');
        $this->addSql('ALTER TABLE `event_report` DROP FOREIGN KEY `FK_209B3B318C078864`');
        $this->addSql('ALTER TABLE `event_report` DROP FOREIGN KEY `FK_7FA6EB81B81B955A`');
        $this->addSql('ALTER TABLE `event_report_message` DROP FOREIGN KEY `FK_B4FEDD8F5CC873FC`');
        $this->addSql('ALTER TABLE `event_report_message` DROP FOREIGN KEY `FK_7265104CDCD751C4`');
        $this->addSql('DROP TABLE `event_report`');
        $this->addSql('DROP TABLE `event_report_message`');
    }
}
