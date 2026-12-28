<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2bb6bf582b62c extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add withdrawal delay and purchase reversals';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `shop_settings` ADD `withdrawal_delay` SMALLINT NOT NULL');
        $this->addSql('UPDATE `shop_settings` SET `withdrawal_delay` = 7');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD `refunded` INT NOT NULL');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD `disputed` INT NOT NULL');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD `dispute` VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD `reversed_tikos` INT NOT NULL');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD `reversals` SMALLINT NOT NULL');
        $this->addSql('CREATE INDEX `IDX_25857DD1C104F7F0` ON `tiko_purchase` (`payment_id`)');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `shop_settings` DROP `withdrawal_delay`');
        $this->addSql('DROP INDEX `IDX_25857DD1C104F7F0` ON `tiko_purchase`');
        $this->addSql('ALTER TABLE `tiko_purchase` DROP `refunded`');
        $this->addSql('ALTER TABLE `tiko_purchase` DROP `disputed`');
        $this->addSql('ALTER TABLE `tiko_purchase` DROP `dispute`');
        $this->addSql('ALTER TABLE `tiko_purchase` DROP `reversed_tikos`');
        $this->addSql('ALTER TABLE `tiko_purchase` DROP `reversals`');
    }
}
