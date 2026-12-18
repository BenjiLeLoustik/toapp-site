<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a284758bbe0cfd extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Let the organizer show or hide the full address of an event';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` ADD `address_visible` TINYINT(1) NOT NULL');
        $this->addSql("UPDATE `event` SET `address_visible` = 1 WHERE `access` NOT IN ('invitation', 'validation')");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `event` DROP `address_visible`');
    }
}
