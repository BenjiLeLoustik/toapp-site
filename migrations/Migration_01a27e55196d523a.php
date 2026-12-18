<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a27e55196d523a extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'User profiles and votes';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `user_vote` (`type` VARCHAR(20) NOT NULL, `positive` TINYINT(1) NOT NULL, `comment` LONGTEXT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `author_id` INT NOT NULL, `target_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_3DEB9C24B343B1BD` ON `user_vote` (`author_id`, `target_id`, `type`)');
        $this->addSql('CREATE INDEX `IDX_35BB692AB005538F` ON `user_vote` (`target_id`, `type`)');
        $this->addSql('ALTER TABLE `user` ADD `public_id` VARCHAR(16) NOT NULL');
        $this->addSql('ALTER TABLE `user` ADD `avatar_path` VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `banner_path` VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `location` VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `bio` LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE `user` ADD `attendance_visible` TINYINT(1) NOT NULL');

        foreach ($this->connection->fetchAllAssociative('SELECT `id` FROM `user`') as $user) {
            $this->addSql('UPDATE `user` SET `public_id` = ?, `attendance_visible` = 1 WHERE `id` = ?', [
                bin2hex(random_bytes(8)),
                $user['id'],
            ]);
        }

        $this->addSql('CREATE UNIQUE INDEX `UNIQ_28FAC21C7005E2DA` ON `user` (`public_id`)');
        $this->addSql('ALTER TABLE `user_vote` ADD CONSTRAINT `FK_DC305C7E0B76AD38` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `user_vote` ADD CONSTRAINT `FK_6F8C39C3841013A6` FOREIGN KEY (`target_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `user_vote` DROP FOREIGN KEY `FK_DC305C7E0B76AD38`');
        $this->addSql('ALTER TABLE `user_vote` DROP FOREIGN KEY `FK_6F8C39C3841013A6`');
        $this->addSql('DROP TABLE `user_vote`');
        $this->addSql('DROP INDEX `UNIQ_28FAC21C7005E2DA` ON `user`');
        $this->addSql('ALTER TABLE `user` DROP `public_id`');
        $this->addSql('ALTER TABLE `user` DROP `avatar_path`');
        $this->addSql('ALTER TABLE `user` DROP `banner_path`');
        $this->addSql('ALTER TABLE `user` DROP `location`');
        $this->addSql('ALTER TABLE `user` DROP `bio`');
        $this->addSql('ALTER TABLE `user` DROP `attendance_visible`');
    }
}
