<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29e2e8b601989 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add event payment modes and Tiko reservation payments';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` ADD `payment` VARCHAR(20) NOT NULL');
        $this->addSql('UPDATE `event` SET `payment` = \'on_site\'');
        $this->addSql('ALTER TABLE `event_reservation` ADD `payment` VARCHAR(20) NOT NULL');
        $this->addSql('UPDATE `event_reservation` SET `payment` = \'on_site\'');
        $this->addSql('ALTER TABLE `event_reservation` ADD `tiko_total` INT NOT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `refunded_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `event_reservation` ADD `paid_out_at` DATETIME DEFAULT NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` DROP `payment`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `payment`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `tiko_total`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `refunded_at`');
        $this->addSql('ALTER TABLE `event_reservation` DROP `paid_out_at`');
    }
}
