<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c1a6ecde5cef extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add expenses, Stripe fees and tax rates for the real revenue';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `expense` (`name` VARCHAR(150) NOT NULL, `category` VARCHAR(20) NOT NULL, `amount` INT NOT NULL, `recurrence` VARCHAR(20) NOT NULL, `spent_on` DATE NOT NULL, `ends_on` DATE DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_D43A0A2F656A8103` ON `expense` (`spent_on`)');
        $this->addSql('ALTER TABLE `shop_settings` ADD `vat_rate` INT NOT NULL');
        $this->addSql('ALTER TABLE `shop_settings` ADD `tax_rate` INT NOT NULL');
        $this->addSql('ALTER TABLE `tiko_purchase` ADD `stripe_fee` INT DEFAULT NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('DROP TABLE `expense`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `vat_rate`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `tax_rate`');
        $this->addSql('ALTER TABLE `tiko_purchase` DROP `stripe_fee`');
    }
}
