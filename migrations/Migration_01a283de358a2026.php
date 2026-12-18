<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a283de358a2026 extends AbstractMigration
{
    private const SUBJECTS = [
        'question' => ['circle-help', 'Question générale'],
        'account' => ['circle-user-round', 'Mon compte'],
        'event' => ['calendar-days', 'Un évènement ou une réservation'],
        'bug' => ['bug', 'Problème sur le site'],
        'partnership' => ['handshake', 'Partenariat'],
        'privacy' => ['shield-check', 'Mes données personnelles'],
        'other' => ['message-circle', 'Autre sujet'],
    ];

    public function getDescription(): string
    {
        return 'Turn the contact subjects into translatable entities';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `contact_subject` (`icon` VARCHAR(50) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_63E68FAB2DFED270` ON `contact_subject` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `contact_subject_translation` (`name` VARCHAR(60) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_94F6C7E7752EC68D` ON `contact_subject_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `contact_message` ADD `subject_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_800898E55D9ABDC9` ON `contact_message` (`subject_id`)');

        foreach (array_values(self::SUBJECTS) as $position => [$icon, $name]) {
            $this->addSql('INSERT INTO `contact_subject` (`icon`, `position`, `enabled`, `created_at`) VALUES (?, ?, 1, NOW())', [$icon, $position]);
            $this->addSql("INSERT INTO `contact_subject_translation` (`translatable_id`, `locale`, `name`) SELECT `id`, 'fr', ? FROM `contact_subject` WHERE `position` = ?", [$name, $position]);
        }

        foreach (array_keys(self::SUBJECTS) as $position => $code) {
            $this->addSql('UPDATE `contact_message` SET `subject_id` = (SELECT `id` FROM `contact_subject` WHERE `position` = ?) WHERE `subject` = ?', [$position, $code]);
        }

        $this->addSql("UPDATE `admin_role` SET `permissions` = JSON_ARRAY_APPEND(`permissions`, '$', 'admin.contact_subjects') WHERE JSON_CONTAINS(`permissions`, '\"admin.contacts\"')");
        $this->addSql('ALTER TABLE `contact_message` DROP `subject`');
        $this->addSql('ALTER TABLE `contact_subject_translation` ADD CONSTRAINT `FK_25DACCA3DE016340` FOREIGN KEY (`translatable_id`) REFERENCES `contact_subject` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `contact_message` ADD CONSTRAINT `FK_800898E55D9ABDC9` FOREIGN KEY (`subject_id`) REFERENCES `contact_subject` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `contact_message` DROP FOREIGN KEY `FK_800898E55D9ABDC9`');
        $this->addSql('ALTER TABLE `contact_subject_translation` DROP FOREIGN KEY `FK_25DACCA3DE016340`');
        $this->addSql('DROP TABLE `contact_subject`');
        $this->addSql('DROP TABLE `contact_subject_translation`');
        $this->addSql("ALTER TABLE `contact_message` ADD `subject` VARCHAR(20) NOT NULL DEFAULT 'other'");
        $this->addSql('ALTER TABLE `contact_message` ALTER `subject` DROP DEFAULT');
        $this->addSql("UPDATE `admin_role` SET `permissions` = JSON_REMOVE(`permissions`, JSON_UNQUOTE(JSON_SEARCH(`permissions`, 'one', 'admin.contact_subjects'))) WHERE JSON_CONTAINS(`permissions`, '\"admin.contact_subjects\"')");
        $this->addSql('DROP INDEX `IDX_800898E55D9ABDC9` ON `contact_message`');
        $this->addSql('ALTER TABLE `contact_message` DROP `subject_id`');
    }
}
