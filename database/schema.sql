-- Enterprise E-Commerce Core Schema
-- MySQL 8.0 / InnoDB

CREATE TABLE IF NOT EXISTS `products` (
    `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `sku`            VARCHAR(64)     NOT NULL,
    `name`           VARCHAR(255)    NOT NULL,
    `price`          DECIMAL(10, 2)  NOT NULL,
    `stock_quantity` INT             NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_sku` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
    `id`              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    `order_reference` VARCHAR(64)         NOT NULL,
    `customer_id`     INT UNSIGNED        NOT NULL,
    `total_amount`    DECIMAL(10, 2)      NOT NULL,
    `status`          ENUM('pending','confirmed','shipped','cancelled') NOT NULL DEFAULT 'confirmed',
    `created_at`      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_reference` (`order_reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data
INSERT INTO `products` (`sku`, `name`, `price`, `stock_quantity`) VALUES
    ('SKU-001', 'Wireless Noise-Cancelling Headphones', 149.99, 50),
    ('SKU-002', 'Mechanical Keyboard USB-C', 89.99, 100);
