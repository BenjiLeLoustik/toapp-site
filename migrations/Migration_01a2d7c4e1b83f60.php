<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2d7c4e1b83f60 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the large format boost';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('ALTER TABLE `event` ADD `highlighted_until` DATETIME DEFAULT NULL');
        $this->addSql("ALTER TABLE `boost_offer` ADD `format` VARCHAR(20) NOT NULL DEFAULT 'top'");
        $this->addSql("ALTER TABLE `event_boost` ADD `format` VARCHAR(20) NOT NULL DEFAULT 'top'");
        $this->addSql('ALTER TABLE `boost_offer` ALTER `format` DROP DEFAULT');
        $this->addSql('ALTER TABLE `event_boost` ALTER `format` DROP DEFAULT');
        $this->addSql("INSERT INTO `boost_offer` (`format`, `days`, `price`, `created_at`, `enabled`, `position`) SELECT 'large', `days`, GREATEST(1, ROUND(`price` / 2)), NOW(), `enabled`, `position` + (SELECT COUNT(*) FROM `boost_offer`) FROM `boost_offer`");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql("DELETE FROM `boost_offer` WHERE `format` = 'large'");
        $this->addSql('ALTER TABLE `event` DROP COLUMN `highlighted_until`');
        $this->addSql('ALTER TABLE `boost_offer` DROP COLUMN `format`');
        $this->addSql('ALTER TABLE `event_boost` DROP COLUMN `format`');
    }
}
