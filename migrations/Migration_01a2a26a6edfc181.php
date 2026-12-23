<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2a26a6edfc181 extends AbstractMigration
{
    private const LOCALE = 'fr';

    private const AMENITIES = [
        ['terrace', 'Terrasse', 'umbrella'],
        ['wifi', 'Wi-Fi gratuit', 'wifi'],
        ['accessible', 'Accès PMR', 'accessibility'],
        ['card_payment', 'Carte bancaire', 'credit-card'],
        ['live_music', 'Musique live', 'mic-vocal'],
        ['dance_floor', 'Piste de danse', 'party-popper'],
        ['happy_hour', 'Happy hour', 'clock-4'],
        ['food', 'Restauration', 'utensils-crossed'],
        ['vegetarian', 'Options végétariennes', 'leaf'],
        ['sports_screen', 'Retransmissions sportives', 'tv'],
        ['private_room', 'Salle privatisable', 'door-closed'],
        ['smoking_area', 'Espace fumeur', 'cigarette'],
        ['air_conditioning', 'Climatisation', 'snowflake'],
        ['parking', 'Parking', 'square-parking'],
        ['public_transport', 'Transports à proximité', 'tram-front'],
        ['pets_allowed', 'Animaux acceptés', 'paw-print'],
    ];

    public function getDescription(): string
    {
        return 'Manage establishment amenities in the administration';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `establishment_amenity` (`icon` VARCHAR(50) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_7DB847EDFF4E0633` ON `establishment_amenity` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `establishment_amenity_translation` (`name` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_F9B964FB1E154531` ON `establishment_amenity_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `establishment_amenity_link` (`establishment_id` INT NOT NULL, `amenity_id` INT NOT NULL, PRIMARY KEY (`establishment_id`, `amenity_id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_C07971E025AE5438` ON `establishment_amenity_link` (`amenity_id`)');
        $this->addSql('ALTER TABLE `establishment_amenity_translation` ADD CONSTRAINT `FK_050C58170B1EB74F` FOREIGN KEY (`translatable_id`) REFERENCES `establishment_amenity` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `establishment_amenity_link` ADD CONSTRAINT `FK_D4A0B29EF4FED3C8` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `establishment_amenity_link` ADD CONSTRAINT `FK_C07971E025AE5438` FOREIGN KEY (`amenity_id`) REFERENCES `establishment_amenity` (`id`) ON DELETE CASCADE');

        foreach (self::AMENITIES as $position => [$code, $name, $icon]) {
            $id = $position + 1;
            $this->addSql('INSERT INTO `establishment_amenity` (`id`, `icon`, `created_at`, `position`, `enabled`) VALUES (?, ?, NOW(), ?, 1)', [$id, $icon, $position]);
            $this->addSql('INSERT INTO `establishment_amenity_translation` (`name`, `locale`, `translatable_id`) VALUES (?, ?, ?)', [$name, self::LOCALE, $id]);
            $this->addSql('INSERT INTO `establishment_amenity_link` (`establishment_id`, `amenity_id`) SELECT `id`, ? FROM `establishment` WHERE JSON_CONTAINS(`amenities`, JSON_QUOTE(?))', [$id, $code]);
        }

        $this->addSql('ALTER TABLE `establishment` DROP `amenities`');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `establishment` ADD `amenities` JSON DEFAULT NULL');
        $this->addSql('UPDATE `establishment` SET `amenities` = JSON_ARRAY()');

        foreach (self::AMENITIES as $position => [$code]) {
            $this->addSql('UPDATE `establishment` SET `amenities` = JSON_ARRAY_APPEND(`amenities`, \'$\', ?) WHERE `id` IN (SELECT `establishment_id` FROM `establishment_amenity_link` WHERE `amenity_id` = ?)', [$code, $position + 1]);
        }

        $this->addSql('ALTER TABLE `establishment` MODIFY `amenities` JSON NOT NULL');
        $this->addSql('ALTER TABLE `establishment_amenity_translation` DROP FOREIGN KEY `FK_050C58170B1EB74F`');
        $this->addSql('ALTER TABLE `establishment_amenity_link` DROP FOREIGN KEY `FK_D4A0B29EF4FED3C8`');
        $this->addSql('ALTER TABLE `establishment_amenity_link` DROP FOREIGN KEY `FK_C07971E025AE5438`');
        $this->addSql('DROP TABLE `establishment_amenity`');
        $this->addSql('DROP TABLE `establishment_amenity_translation`');
        $this->addSql('DROP TABLE `establishment_amenity_link`');
    }
}
