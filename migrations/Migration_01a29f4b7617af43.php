<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29f4b7617af43 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Tiko pack discounts';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `tiko_pack` ADD `discount_type` VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE `tiko_pack` ADD `discount` INT NOT NULL');
        $this->addSql("UPDATE `tiko_pack` SET `discount_type` = 'amount', `discount` = `tikos` - `price` WHERE `price` < `tikos`");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `tiko_pack` DROP `discount_type`');
        $this->addSql('ALTER TABLE `tiko_pack` DROP `discount`');
    }
}
