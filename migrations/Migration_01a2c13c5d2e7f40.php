<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c13c5d2e7f40 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the built-in Lucide and brand icon packs';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql("DELETE FROM `website_icon_pack` WHERE `slug` IN ('lucide', 'brand') AND `source` IS NULL");
        $this->addSql("UPDATE `website_social_link` SET `icon` = CONCAT('simple-icons:', SUBSTRING(`icon`, 7)) WHERE `icon` LIKE 'brand:%'");
        $this->addSql("UPDATE `contact_detail` SET `icon` = CONCAT('simple-icons:', SUBSTRING(`icon`, 7)) WHERE `icon` LIKE 'brand:%'");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql("UPDATE `website_social_link` SET `icon` = CONCAT('brand:', SUBSTRING(`icon`, 14)) WHERE `icon` LIKE 'simple-icons:%'");
        $this->addSql("UPDATE `contact_detail` SET `icon` = CONCAT('brand:', SUBSTRING(`icon`, 14)) WHERE `icon` LIKE 'simple-icons:%'");
    }
}
