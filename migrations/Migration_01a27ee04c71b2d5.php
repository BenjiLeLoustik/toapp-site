<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27ee04c71b2d5 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Date the import of the localities of a country';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `website_country` ADD `localities_imported_at` DATETIME DEFAULT NULL');
        $this->addSql('UPDATE `website_country` SET `localities_imported_at` = NOW() WHERE `code` IN (SELECT `country_code` FROM `locality`)');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `website_country` DROP `localities_imported_at`');
    }
}
