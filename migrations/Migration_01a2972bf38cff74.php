<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2972bf38cff74 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add establishment reviews';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `establishment_review` (`rating` SMALLINT NOT NULL, `comment` LONGTEXT DEFAULT NULL, `reply` LONGTEXT DEFAULT NULL, `replied_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `establishment_id` INT NOT NULL, `author_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_4C4B2D7D8FA9FC33` ON `establishment_review` (`establishment_id`, `author_id`)');
        $this->addSql('CREATE INDEX `IDX_A6CE606A15963836` ON `establishment_review` (`author_id`)');
        $this->addSql('ALTER TABLE `user_report` ADD `establishment_review_url` VARCHAR(200) DEFAULT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `about_establishment_review` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `user_report` ADD `establishment_review_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_34841AB344CD1824` ON `user_report` (`establishment_review_id`)');
        $this->addSql('ALTER TABLE `establishment_review` ADD CONSTRAINT `FK_02DFE2702967A80D` FOREIGN KEY (`establishment_id`) REFERENCES `establishment` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `establishment_review` ADD CONSTRAINT `FK_A6CE606A15963836` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `user_report` ADD CONSTRAINT `FK_34841AB344CD1824` FOREIGN KEY (`establishment_review_id`) REFERENCES `establishment_review` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `user_report` DROP FOREIGN KEY `FK_34841AB344CD1824`');
        $this->addSql('ALTER TABLE `establishment_review` DROP FOREIGN KEY `FK_02DFE2702967A80D`');
        $this->addSql('ALTER TABLE `establishment_review` DROP FOREIGN KEY `FK_A6CE606A15963836`');
        $this->addSql('DROP TABLE `establishment_review`');
        $this->addSql('DROP INDEX `IDX_34841AB344CD1824` ON `user_report`');
        $this->addSql('ALTER TABLE `user_report` DROP `establishment_review_url`');
        $this->addSql('ALTER TABLE `user_report` DROP `about_establishment_review`');
        $this->addSql('ALTER TABLE `user_report` DROP `establishment_review_id`');
    }
}
