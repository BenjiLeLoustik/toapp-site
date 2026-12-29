<?php

declare(strict_types=1);

namespace Migrations;

use NeoPHP\Package\Orm\Contract\AbstractMigration;

class Migration_01a2c162607bc4ff extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the store: products, variants, shipping zones, carts and orders';
    }

    public function up(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('CREATE TABLE `cart_item` (`quantity` SMALLINT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `user_id` INT NOT NULL, `variant_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_E7FDD3E6C1E5F3F8` ON `cart_item` (`user_id`, `variant_id`)');
        $this->addSql('CREATE INDEX `IDX_D6B8B9F6B5AC33DC` ON `cart_item` (`variant_id`)');
        $this->addSql('CREATE TABLE `product` (`type` VARCHAR(20) NOT NULL, `price` INT NOT NULL, `weight` INT DEFAULT NULL, `length` INT DEFAULT NULL, `width` INT DEFAULT NULL, `height` INT DEFAULT NULL, `max_per_order` SMALLINT DEFAULT NULL, `featured` TINYINT(1) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `enabled` TINYINT(1) NOT NULL, `slug` VARCHAR(150) NOT NULL, `category_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_0FE9347808AE9A40` ON `product` (`slug`)');
        $this->addSql('CREATE INDEX `IDX_4D4240E805A1C387` ON `product` (`enabled`)');
        $this->addSql('CREATE INDEX `IDX_C68C496E44F0FD2A` ON `product` (`category_id`)');
        $this->addSql('CREATE TABLE `product_category` (`icon` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_309C0CAED2375558` ON `product_category` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `product_category_translation` (`name` VARCHAR(100) NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_AFD7098AE5306F94` ON `product_category_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `product_photo` (`path` VARCHAR(255) NOT NULL, `color_name` VARCHAR(60) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `product_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_193E3055CDF5730B` ON `product_photo` (`product_id`)');
        $this->addSql('CREATE TABLE `product_translation` (`name` VARCHAR(150) NOT NULL, `description` LONGTEXT DEFAULT NULL, `details` LONGTEXT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `locale` VARCHAR(40) NOT NULL, `translatable_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_9E896435B9F6B9C2` ON `product_translation` (`translatable_id`, `locale`)');
        $this->addSql('CREATE TABLE `product_variant` (`size` VARCHAR(40) DEFAULT NULL, `color_name` VARCHAR(60) DEFAULT NULL, `color_hex` VARCHAR(7) DEFAULT NULL, `sku` VARCHAR(60) DEFAULT NULL, `price` INT DEFAULT NULL, `weight` INT DEFAULT NULL, `stock` INT DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, `product_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_31CA609F1D639990` ON `product_variant` (`product_id`)');
        $this->addSql('CREATE TABLE `shipping_address` (`id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `first_name` VARCHAR(100) NOT NULL, `last_name` VARCHAR(100) NOT NULL, `address` VARCHAR(150) NOT NULL, `address_extra` VARCHAR(150) DEFAULT NULL, `postal_code` VARCHAR(12) NOT NULL, `city_name` VARCHAR(100) NOT NULL, `country_code` VARCHAR(2) NOT NULL, `phone` VARCHAR(30) DEFAULT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_9BE70F64DF34F998` ON `shipping_address` (`user_id`)');
        $this->addSql('CREATE TABLE `shipping_rate` (`max_weight` INT NOT NULL, `price` INT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `zone_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_710A04EA6F2FC1A2` ON `shipping_rate` (`zone_id`)');
        $this->addSql('CREATE TABLE `shipping_zone` (`name` VARCHAR(100) NOT NULL, `countries` JSON NOT NULL, `postal_prefixes` JSON NOT NULL, `excluded_prefixes` JSON NOT NULL, `free_from` INT DEFAULT NULL, `delay` VARCHAR(100) DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `position` SMALLINT NOT NULL, `enabled` TINYINT(1) NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_D190C9A84B6A0C60` ON `shipping_zone` (`enabled`, `position`)');
        $this->addSql('CREATE TABLE `store_order` (`reference` VARCHAR(20) NOT NULL, `status` VARCHAR(20) NOT NULL, `items_total` INT NOT NULL, `shipping_price` INT NOT NULL, `weight` INT NOT NULL, `zone_name` VARCHAR(100) DEFAULT NULL, `delay` VARCHAR(100) DEFAULT NULL, `comment` VARCHAR(500) DEFAULT NULL, `carrier` VARCHAR(100) DEFAULT NULL, `tracking_number` VARCHAR(100) DEFAULT NULL, `tracking_url` VARCHAR(500) DEFAULT NULL, `digital_content` LONGTEXT DEFAULT NULL, `cancel_note` VARCHAR(1000) DEFAULT NULL, `prepared_at` DATETIME DEFAULT NULL, `content_sent_at` DATETIME DEFAULT NULL, `shipped_at` DATETIME DEFAULT NULL, `delivered_at` DATETIME DEFAULT NULL, `cancelled_at` DATETIME DEFAULT NULL, `id` INT NOT NULL AUTO_INCREMENT, `created_at` DATETIME NOT NULL, `updated_at` DATETIME DEFAULT NULL, `first_name` VARCHAR(100) NOT NULL, `last_name` VARCHAR(100) NOT NULL, `address` VARCHAR(150) NOT NULL, `address_extra` VARCHAR(150) DEFAULT NULL, `postal_code` VARCHAR(12) NOT NULL, `city_name` VARCHAR(100) NOT NULL, `country_code` VARCHAR(2) NOT NULL, `phone` VARCHAR(30) DEFAULT NULL, `user_id` INT NOT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE UNIQUE INDEX `UNIQ_0F473B13B72C0782` ON `store_order` (`reference`)');
        $this->addSql('CREATE INDEX `IDX_343A10BE6791AE6E` ON `store_order` (`status`)');
        $this->addSql('CREATE INDEX `IDX_AFF5E65CE5A0E161` ON `store_order` (`user_id`)');
        $this->addSql('CREATE TABLE `store_order_item` (`name` VARCHAR(150) NOT NULL, `options` VARCHAR(110) DEFAULT NULL, `sku` VARCHAR(60) DEFAULT NULL, `color_name` VARCHAR(60) DEFAULT NULL, `physical` TINYINT(1) NOT NULL, `unit_price` INT NOT NULL, `weight` INT NOT NULL, `quantity` SMALLINT NOT NULL, `id` INT NOT NULL AUTO_INCREMENT, `order_id` INT NOT NULL, `product_id` INT DEFAULT NULL, `variant_id` INT DEFAULT NULL, PRIMARY KEY (`id`)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE INDEX `IDX_70375234FB5E279F` ON `store_order_item` (`order_id`)');
        $this->addSql('CREATE INDEX `IDX_5365F23BABEEA15B` ON `store_order_item` (`product_id`)');
        $this->addSql('CREATE INDEX `IDX_7BA8C7584958039D` ON `store_order_item` (`variant_id`)');
        $this->addSql('ALTER TABLE `shop_settings` ADD `store_open` TINYINT(1) NOT NULL');
        $this->addSql('ALTER TABLE `cart_item` ADD CONSTRAINT `FK_AEAAA918171821E6` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `cart_item` ADD CONSTRAINT `FK_D6B8B9F6B5AC33DC` FOREIGN KEY (`variant_id`) REFERENCES `product_variant` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `product` ADD CONSTRAINT `FK_C68C496E44F0FD2A` FOREIGN KEY (`category_id`) REFERENCES `product_category` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `product_category_translation` ADD CONSTRAINT `FK_67F90B87ED1C94B3` FOREIGN KEY (`translatable_id`) REFERENCES `product_category` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `product_photo` ADD CONSTRAINT `FK_193E3055CDF5730B` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `product_translation` ADD CONSTRAINT `FK_E748205D2C12E8CB` FOREIGN KEY (`translatable_id`) REFERENCES `product` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `product_variant` ADD CONSTRAINT `FK_31CA609F1D639990` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `shipping_address` ADD CONSTRAINT `FK_9BE70F64DF34F998` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `shipping_rate` ADD CONSTRAINT `FK_710A04EA6F2FC1A2` FOREIGN KEY (`zone_id`) REFERENCES `shipping_zone` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `store_order` ADD CONSTRAINT `FK_AFF5E65CE5A0E161` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `store_order_item` ADD CONSTRAINT `FK_70375234FB5E279F` FOREIGN KEY (`order_id`) REFERENCES `store_order` (`id`) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE `store_order_item` ADD CONSTRAINT `FK_5365F23BABEEA15B` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE `store_order_item` ADD CONSTRAINT `FK_7BA8C7584958039D` FOREIGN KEY (`variant_id`) REFERENCES `product_variant` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        $this->abortIf($this->getPlatformName() !== 'mysql', 'This migration was generated for mysql.');

        $this->addSql('ALTER TABLE `cart_item` DROP FOREIGN KEY `FK_AEAAA918171821E6`');
        $this->addSql('ALTER TABLE `cart_item` DROP FOREIGN KEY `FK_D6B8B9F6B5AC33DC`');
        $this->addSql('ALTER TABLE `product` DROP FOREIGN KEY `FK_C68C496E44F0FD2A`');
        $this->addSql('ALTER TABLE `product_category_translation` DROP FOREIGN KEY `FK_67F90B87ED1C94B3`');
        $this->addSql('ALTER TABLE `product_photo` DROP FOREIGN KEY `FK_193E3055CDF5730B`');
        $this->addSql('ALTER TABLE `product_translation` DROP FOREIGN KEY `FK_E748205D2C12E8CB`');
        $this->addSql('ALTER TABLE `product_variant` DROP FOREIGN KEY `FK_31CA609F1D639990`');
        $this->addSql('ALTER TABLE `shipping_address` DROP FOREIGN KEY `FK_9BE70F64DF34F998`');
        $this->addSql('ALTER TABLE `shipping_rate` DROP FOREIGN KEY `FK_710A04EA6F2FC1A2`');
        $this->addSql('ALTER TABLE `store_order` DROP FOREIGN KEY `FK_AFF5E65CE5A0E161`');
        $this->addSql('ALTER TABLE `store_order_item` DROP FOREIGN KEY `FK_70375234FB5E279F`');
        $this->addSql('ALTER TABLE `store_order_item` DROP FOREIGN KEY `FK_5365F23BABEEA15B`');
        $this->addSql('ALTER TABLE `store_order_item` DROP FOREIGN KEY `FK_7BA8C7584958039D`');
        $this->addSql('DROP TABLE `cart_item`');
        $this->addSql('DROP TABLE `product`');
        $this->addSql('DROP TABLE `product_category`');
        $this->addSql('DROP TABLE `product_category_translation`');
        $this->addSql('DROP TABLE `product_photo`');
        $this->addSql('DROP TABLE `product_translation`');
        $this->addSql('DROP TABLE `product_variant`');
        $this->addSql('DROP TABLE `shipping_address`');
        $this->addSql('DROP TABLE `shipping_rate`');
        $this->addSql('DROP TABLE `shipping_zone`');
        $this->addSql('DROP TABLE `store_order`');
        $this->addSql('DROP TABLE `store_order_item`');
        $this->addSql('ALTER TABLE `shop_settings` DROP `store_open`');
    }
}
