<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a29e9c7931a079 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add shop settings';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `shop_settings` (`shop_open` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `shop_settings_translation` (`shop_title` VARCHAR(100) DEFAULT NULL, `shop_lead` VARCHAR(250) DEFAULT NULL, `shop_notice` VARCHAR(300) DEFAULT NULL, `shop_closed_message` VARCHAR(300) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_46E7E5CCFE9E0180` ON `shop_settings_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `shop_settings_translation` ADD CONSTRAINT `FK_8385C8D496A7E9DF` FOREIGN KEY (`translatable_id`) REFERENCES `shop_settings` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `shop_settings_translation` DROP FOREIGN KEY `FK_8385C8D496A7E9DF`');
        $this->addSql('DROP TABLE `shop_settings`');
        $this->addSql('DROP TABLE `shop_settings_translation`');
    }
}
