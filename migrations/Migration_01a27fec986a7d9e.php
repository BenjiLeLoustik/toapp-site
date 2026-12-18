<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27fec986a7d9e extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the newsletters';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `newsletter` (`status` VARCHAR(20) NOT NULL, `started_at` DATETIME DEFAULT NULL, `sent_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `author_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_B6FB346BA86226F9` ON `newsletter` (`author_id`)');
        $this->addSql('CREATE TABLE `newsletter_delivery` (`status` VARCHAR(20) NOT NULL, `sent_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `newsletter_id` INT NOT NULL, `subscriber_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_B23632EEAF69A523` ON `newsletter_delivery` (`newsletter_id`, `subscriber_id`)');
        $this->addSql('CREATE INDEX `IDX_751CEC23E50BEBBD` ON `newsletter_delivery` (`newsletter_id`, `status`)');
        $this->addSql('CREATE INDEX `IDX_DD6BA703B7A375DC` ON `newsletter_delivery` (`subscriber_id`)');
        $this->addSql('CREATE TABLE `newsletter_subscriber` (`email` VARCHAR(180) NOT NULL, `token` VARCHAR(64) NOT NULL, `locale` VARCHAR(12) NOT NULL, `unsubscribed_at` DATETIME DEFAULT NULL, `source_hash` VARCHAR(64) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_8634A2039F4BFFCB` ON `newsletter_subscriber` (`email`)');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_DD196522F35693B8` ON `newsletter_subscriber` (`token`)');
        $this->addSql('CREATE INDEX `IDX_F4726325D892784C` ON `newsletter_subscriber` (`unsubscribed_at`)');
        $this->addSql('CREATE INDEX `IDX_AA5711AAE99BE81D` ON `newsletter_subscriber` (`source_hash`, `created_at`)');
        $this->addSql('CREATE TABLE `newsletter_translation` (`subject` VARCHAR(150) NOT NULL, `preheader` VARCHAR(200) DEFAULT NULL, `content` LONGTEXT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_8E4FF8F24347F025` ON `newsletter_translation` (`translatable_id`, `locale`)');
        $this->addSql('ALTER TABLE `newsletter` ADD CONSTRAINT `FK_B6FB346BA86226F9` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `newsletter_delivery` ADD CONSTRAINT `FK_DE93E17516E5ED6F` FOREIGN KEY (`newsletter_id`) REFERENCES `newsletter` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `newsletter_delivery` ADD CONSTRAINT `FK_DD6BA703B7A375DC` FOREIGN KEY (`subscriber_id`) REFERENCES `newsletter_subscriber` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `newsletter_translation` ADD CONSTRAINT `FK_3C5A15109761E093` FOREIGN KEY (`translatable_id`) REFERENCES `newsletter` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `newsletter` DROP FOREIGN KEY `FK_B6FB346BA86226F9`');
        $this->addSql('ALTER TABLE `newsletter_delivery` DROP FOREIGN KEY `FK_DE93E17516E5ED6F`');
        $this->addSql('ALTER TABLE `newsletter_delivery` DROP FOREIGN KEY `FK_DD6BA703B7A375DC`');
        $this->addSql('ALTER TABLE `newsletter_translation` DROP FOREIGN KEY `FK_3C5A15109761E093`');
        $this->addSql('DROP TABLE `newsletter`');
        $this->addSql('DROP TABLE `newsletter_delivery`');
        $this->addSql('DROP TABLE `newsletter_subscriber`');
        $this->addSql('DROP TABLE `newsletter_translation`');
    }
}
