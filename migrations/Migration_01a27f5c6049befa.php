<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27f5c6049befa extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Credit the images of the cities';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `city` ADD `image_author` VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE `city` ADD `image_license` VARCHAR(60) DEFAULT NULL');
        $this->addSql('ALTER TABLE `city` ADD `image_source` VARCHAR(1000) DEFAULT NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `city` DROP `image_author`');
        $this->addSql('ALTER TABLE `city` DROP `image_license`');
        $this->addSql('ALTER TABLE `city` DROP `image_source`');
    }
}
