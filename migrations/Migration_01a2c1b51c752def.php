<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c1b51c752def extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add store discounts and coupons';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `store_coupon` (`code` VARCHAR(30) NOT NULL, `type` VARCHAR(10) NOT NULL, `discount_value` INT DEFAULT NULL, `targets` JSON DEFAULT NULL, `minimum_amount` INT DEFAULT NULL, `starts_at` DATETIME DEFAULT NULL, `expires_at` DATETIME DEFAULT NULL, `max_uses` INT DEFAULT NULL, `max_per_user` INT DEFAULT NULL, `combinable` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_742CA9D59B014136` ON `store_coupon` (`code`)');
        $this->addSql('ALTER TABLE `product` ADD `discount_type` VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE `product` ADD `discount_value` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `product` ADD `discount_starts_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `product` ADD `discount_ends_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `product_variant` ADD `own_discount` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `product_variant` ADD `discount_type` VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE `product_variant` ADD `discount_value` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `product_variant` ADD `discount_starts_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `product_variant` ADD `discount_ends_at` DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE `store_order` ADD `coupon_code` VARCHAR(30) DEFAULT NULL');
        $this->addSql('ALTER TABLE `store_order` ADD `discount` INT NOT NULL');
        $this->addSql('ALTER TABLE `store_order` ADD `coupon_id` INT DEFAULT NULL');
        $this->addSql('CREATE INDEX `IDX_3783FEC24340D9A2` ON `store_order` (`coupon_id`)');
        $this->addSql('ALTER TABLE `store_order_item` ADD `original_price` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE `store_order` ADD CONSTRAINT `FK_3783FEC24340D9A2` FOREIGN KEY (`coupon_id`) REFERENCES `store_coupon` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `store_order` DROP FOREIGN KEY `FK_3783FEC24340D9A2`');
        $this->addSql('DROP TABLE `store_coupon`');
        $this->addSql('ALTER TABLE `product` DROP `discount_type`');
        $this->addSql('ALTER TABLE `product` DROP `discount_value`');
        $this->addSql('ALTER TABLE `product` DROP `discount_starts_at`');
        $this->addSql('ALTER TABLE `product` DROP `discount_ends_at`');
        $this->addSql('ALTER TABLE `product_variant` DROP `own_discount`');
        $this->addSql('ALTER TABLE `product_variant` DROP `discount_type`');
        $this->addSql('ALTER TABLE `product_variant` DROP `discount_value`');
        $this->addSql('ALTER TABLE `product_variant` DROP `discount_starts_at`');
        $this->addSql('ALTER TABLE `product_variant` DROP `discount_ends_at`');
        $this->addSql('DROP INDEX `IDX_3783FEC24340D9A2` ON `store_order`');
        $this->addSql('ALTER TABLE `store_order` DROP `coupon_code`');
        $this->addSql('ALTER TABLE `store_order` DROP `discount`');
        $this->addSql('ALTER TABLE `store_order` DROP `coupon_id`');
        $this->addSql('ALTER TABLE `store_order_item` DROP `original_price`');
    }
}
