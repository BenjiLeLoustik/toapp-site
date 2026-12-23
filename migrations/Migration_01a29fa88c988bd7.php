<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29fa88c988bd7 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add shop payment mode';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `shop_settings` ADD `payment_mode` VARCHAR(10) NOT NULL');
        $this->addSql("UPDATE `shop_settings` SET `payment_mode` = 'live'");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `shop_settings` DROP `payment_mode`');
    }
}
