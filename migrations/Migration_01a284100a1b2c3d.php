<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a284100a1b2c3d extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Keep the parts of the phone numbers and addresses of the contact information';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_detail` ADD `data` JSON DEFAULT NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_detail` DROP `data`');
    }
}
