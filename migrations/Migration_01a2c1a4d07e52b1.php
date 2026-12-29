<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c1a4d07e52b1 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Show the revenue block on the dashboard of full access roles';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('UPDATE `admin_role` SET `dashboard` = JSON_ARRAY_APPEND(`dashboard`, \'$\', \'revenue\') WHERE `full_access` = 1 AND `dashboard` IS NOT NULL AND JSON_SEARCH(`dashboard`, \'one\', \'revenue\') IS NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was written for mysql.');

        $this->addSql('UPDATE `admin_role` SET `dashboard` = JSON_REMOVE(`dashboard`, JSON_UNQUOTE(JSON_SEARCH(`dashboard`, \'one\', \'revenue\'))) WHERE JSON_SEARCH(`dashboard`, \'one\', \'revenue\') IS NOT NULL');
    }
}
