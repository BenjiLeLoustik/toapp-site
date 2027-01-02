<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2d9b7c35e8d12 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Limit the professional pages of each membership plan';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('ALTER TABLE `membership_plan` ADD `page_limit` SMALLINT DEFAULT NULL');
        $this->addSql("UPDATE `membership_plan` SET `page_limit` = CASE WHEN `standard` = 1 THEN 0 WHEN `event_limit` IS NULL THEN 10 WHEN JSON_CONTAINS(`features`, '\"statistics\"') THEN 1 ELSE 0 END");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('ALTER TABLE `membership_plan` DROP COLUMN `page_limit`');
    }
}
