<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2840036435143 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Let a contact subject ask for a detail';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_message` ADD `subject_detail` VARCHAR(150) DEFAULT NULL');
        $this->addSql('ALTER TABLE `contact_subject` ADD `needs_detail` TINYINT(1) NOT NULL');
        $this->addSql("UPDATE `contact_subject` SET `needs_detail` = 1 WHERE `id` IN (SELECT `translatable_id` FROM `contact_subject_translation` WHERE `locale` = 'fr' AND `name` = 'Autre sujet')");
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_message` DROP `subject_detail`');
        $this->addSql('ALTER TABLE `contact_subject` DROP `needs_detail`');
    }
}
