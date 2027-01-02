<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2d9a1f4c07e35 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Let the administration choose the features of each membership plan';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('ALTER TABLE `membership_plan` ADD `features` JSON DEFAULT NULL');
        $this->addSql("UPDATE `membership_plan` SET `features` = IF(`statistics` = 1, '[\"statistics\",\"dates\",\"promo_codes\",\"questions\",\"team\",\"boosts\"]', '[\"dates\",\"promo_codes\",\"questions\",\"team\",\"boosts\"]')");
        $this->addSql('ALTER TABLE `membership_plan` MODIFY `features` JSON NOT NULL');
        $this->addSql('ALTER TABLE `membership_plan` DROP COLUMN `statistics`');
        $this->addSql('ALTER TABLE `membership_plan_translation` ADD `advantages` LONGTEXT DEFAULT NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('ALTER TABLE `membership_plan` ADD `statistics` TINYINT(1) NOT NULL DEFAULT 0');
        $this->addSql("UPDATE `membership_plan` SET `statistics` = 1 WHERE JSON_CONTAINS(`features`, '\"statistics\"')");
        $this->addSql('ALTER TABLE `membership_plan` ALTER `statistics` DROP DEFAULT');
        $this->addSql('ALTER TABLE `membership_plan` DROP COLUMN `features`');
        $this->addSql('ALTER TABLE `membership_plan_translation` DROP COLUMN `advantages`');
    }
}
