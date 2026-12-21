<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a294800b3d7d1c extends AbstractMigration
{
    private const LOCALE = 'fr';

    private const TYPES = [
        ['bar', 'Bar', 'beer'],
        ['pub', 'Pub', 'beer'],
        ['cocktail_bar', 'Bar à cocktails', 'martini'],
        ['wine_bar', 'Bar à vin', 'wine'],
        ['nightclub', 'Discothèque', 'disc-3'],
        ['restaurant', 'Restaurant', 'utensils'],
        ['cafe', 'Café', 'coffee'],
        ['concert_hall', 'Salle de concert', 'music'],
        ['theatre', 'Théâtre', 'drama'],
        ['cinema', 'Cinéma', 'clapperboard'],
        ['gallery', 'Galerie, musée', 'frame'],
        ['hotel', 'Hôtel', 'bed-double'],
        ['sports', 'Lieu sportif', 'dumbbell'],
        ['venue', 'Salle de réception', 'building-2'],
        ['other', 'Autre lieu', 'store'],
    ];

    public function getDescription(): string
    {
        return 'Manage establishment types in the administration';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `establishment_type` (`icon` VARCHAR(50) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_8D4B34B430387B2B` ON `establishment_type` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `establishment_type_translation` (`name` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_9940DC0B1EA4059A` ON `establishment_type_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `establishment_type_translation` ADD CONSTRAINT `FK_5534A3EF539359C9` FOREIGN KEY (`translatable_id`) REFERENCES `establishment_type` (`id`) ON DELETE CASCADE');

        foreach (self::TYPES as $position => [$code, $name, $icon]) {
            $id = $position + 1;
            $this->addSql('INSERT INTO `establishment_type` (`id`, `icon`, `created_at`, `position`, `enabled`) VALUES (?, ?, NOW(), ?, 1)', [$id, $icon, $position]);
            $this->addSql('INSERT INTO `establishment_type_translation` (`name`, `locale`, `translatable_id`) VALUES (?, ?, ?)', [$name, self::LOCALE, $id]);
        }

        $this->addSql('ALTER TABLE `establishment` ADD `type_id` INT DEFAULT NULL');

        foreach (self::TYPES as $position => [$code]) {
            $this->addSql('UPDATE `establishment` SET `type_id` = ? WHERE `type` = ?', [$position + 1, $code]);
        }

        $this->addSql('UPDATE `establishment` SET `type_id` = ? WHERE `type_id` IS NULL', [count(self::TYPES)]);
        $this->addSql('ALTER TABLE `establishment` MODIFY `type_id` INT NOT NULL');
        $this->addSql('CREATE INDEX `IDX_EF6BDA25198A7C77` ON `establishment` (`type_id`)');
        $this->addSql('ALTER TABLE `establishment` ADD CONSTRAINT `FK_EF6BDA25198A7C77` FOREIGN KEY (`type_id`) REFERENCES `establishment_type` (`id`)');
        $this->addSql('ALTER TABLE `establishment` DROP `type`');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `establishment` ADD `type` VARCHAR(30) NOT NULL DEFAULT \'other\'');

        foreach (self::TYPES as $position => [$code]) {
            $this->addSql('UPDATE `establishment` SET `type` = ? WHERE `type_id` = ?', [$code, $position + 1]);
        }

        $this->addSql('ALTER TABLE `establishment` ALTER `type` DROP DEFAULT');
        $this->addSql('ALTER TABLE `establishment` DROP FOREIGN KEY `FK_EF6BDA25198A7C77`');
        $this->addSql('DROP INDEX `IDX_EF6BDA25198A7C77` ON `establishment`');
        $this->addSql('ALTER TABLE `establishment` DROP `type_id`');
        $this->addSql('ALTER TABLE `establishment_type_translation` DROP FOREIGN KEY `FK_5534A3EF539359C9`');
        $this->addSql('DROP TABLE `establishment_type_translation`');
        $this->addSql('DROP TABLE `establishment_type`');
    }
}
