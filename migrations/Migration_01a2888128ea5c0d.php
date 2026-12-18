<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2888128ea5c0d extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add organizer follows';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `user_follow` (`created_at` DATETIME NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `follower_id` INT NOT NULL, `organizer_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_F8D7559D0235BDC1` ON `user_follow` (`follower_id`, `organizer_id`)');
        $this->addSql('CREATE INDEX `IDX_42BCDBD11E4BA1BC` ON `user_follow` (`organizer_id`)');
        $this->addSql('ALTER TABLE `user_follow` ADD CONSTRAINT `FK_C9EDA4FA012342D2` FOREIGN KEY (`follower_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `user_follow` ADD CONSTRAINT `FK_42BCDBD11E4BA1BC` FOREIGN KEY (`organizer_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `user_follow` DROP FOREIGN KEY `FK_C9EDA4FA012342D2`');
        $this->addSql('ALTER TABLE `user_follow` DROP FOREIGN KEY `FK_42BCDBD11E4BA1BC`');
        $this->addSql('DROP TABLE `user_follow`');
    }
}
