<?php

declare(strict_types=1);

namespace Migrations;

use App\Entity\City;
use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27e09eeba5000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cities';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `city` (`name` VARCHAR(150) NOT NULL, `slug` VARCHAR(150) NOT NULL, `country_code` VARCHAR(2) NOT NULL, `image_path` VARCHAR(255) DEFAULT NULL, `featured` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_7291F3869CD827F0` ON `city` (`country_code`, `slug`)');
        $this->addSql('ALTER TABLE `event` ADD `city_id` INT DEFAULT NULL');

        $created = [];

        foreach ($this->connection->fetchAllAssociative('SELECT `id`, `city`, `country_code` FROM `event` ORDER BY `id`') as $event) {
            $city = (new City())
                ->setName($event['city'])
                ->setCountryCode($event['country_code']);
            $key = $city->getCountryCode() . '|' . $city->getSlug();

            if (!isset($created[$key])) {
                $created[$key] = true;
                $this->addSql('INSERT INTO `city` (`name`, `slug`, `country_code`, `featured`, `created_at`) VALUES (?, ?, ?, 0, NOW())', [
                    $city->getName(),
                    $city->getSlug(),
                    $city->getCountryCode(),
                ]);
            }

            $this->addSql('UPDATE `event` SET `city_id` = (SELECT `id` FROM `city` WHERE `country_code` = ? AND `slug` = ?) WHERE `id` = ?', [
                $city->getCountryCode(),
                $city->getSlug(),
                $event['id'],
            ]);
        }

        $this->addSql('ALTER TABLE `event` MODIFY `city_id` INT NOT NULL');
        $this->addSql('CREATE INDEX `IDX_D043E0491312EE0E` ON `event` (`city_id`)');
        $this->addSql('ALTER TABLE `event` ADD CONSTRAINT `FK_D043E0491312EE0E` FOREIGN KEY (`city_id`) REFERENCES `city` (`id`)');
        $this->addSql('ALTER TABLE `event` DROP `city`');
        $this->addSql('ALTER TABLE `event` DROP `country_code`');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql("ALTER TABLE `event` ADD `city` VARCHAR(150) NOT NULL DEFAULT '', ADD `country_code` VARCHAR(2) NOT NULL DEFAULT ''");
        $this->addSql('UPDATE `event` e INNER JOIN `city` c ON c.`id` = e.`city_id` SET e.`city` = c.`name`, e.`country_code` = c.`country_code`');
        $this->addSql('ALTER TABLE `event` DROP FOREIGN KEY `FK_D043E0491312EE0E`');
        $this->addSql('DROP INDEX `IDX_D043E0491312EE0E` ON `event`');
        $this->addSql('ALTER TABLE `event` DROP `city_id`');
        $this->addSql('DROP TABLE `city`');
    }
}
