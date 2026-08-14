-- ============================================================
--  schema.sql — PhoneVault Enterprise Fullstock Database Schema
--  Database : startup_db
--  Charset  : utf8mb4 / utf8mb4_unicode_ci
--  Engine   : InnoDB
-- ============================================================

-- Create & select database
CREATE DATABASE IF NOT EXISTS `startup_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `startup_db`;

-- ============================================================
--  TABLE: admins
--  Stores system administrator credentials and profile data.
--  Default seed: username=admin / password=admin123 (bcrypt)
-- ============================================================
CREATE TABLE IF NOT EXISTS `admins` (
    `id`         INT            NOT NULL AUTO_INCREMENT,
    `username`   VARCHAR(50)    NOT NULL,
    `password`   VARCHAR(255)   NOT NULL COMMENT 'bcrypt-hashed password (PASSWORD_BCRYPT)',
    `full_name`  VARCHAR(100)   NOT NULL DEFAULT 'System Administrator',
    `email`      VARCHAR(100)   NOT NULL DEFAULT 'admin@phonevault.local',
    `role`       VARCHAR(50)    NOT NULL DEFAULT 'Superadmin',
    `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='System administrators for the PhoneVault portal';


-- ============================================================
--  TABLE: items
--  Stores the fullstock smartphone & device inventory catalog.
-- ============================================================
CREATE TABLE IF NOT EXISTS `items` (
    `id`          INT              NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(150)     NOT NULL              COMMENT 'Device model name, e.g. Samsung Galaxy S24 Ultra',
    `brand`       VARCHAR(50)      NOT NULL DEFAULT 'Other' COMMENT 'Brand manufacturer (Apple, Samsung, Xiaomi, etc.)',
    `sku`         VARCHAR(50)      NULL                  COMMENT 'Stock Keeping Unit Code (e.g. PV-SAM-S24U)',
    `description` TEXT                                   COMMENT 'Specs, features, condition or notes',
    `price`       DECIMAL(10, 2)   NOT NULL DEFAULT 0.00 COMMENT 'Selling price in PHP (₱)',
    `cost_price`  DECIMAL(10, 2)   NOT NULL DEFAULT 0.00 COMMENT 'Wholesale / Cost price in PHP (₱)',
    `stock_qty`   INT              NOT NULL DEFAULT 10   COMMENT 'Current available inventory units',
    `min_stock`   INT              NOT NULL DEFAULT 5    COMMENT 'Low stock threshold alert trigger',
    `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_items_brand`      (`brand`),
    KEY `idx_items_sku`        (`sku`),
    KEY `idx_items_price`      (`price`),
    KEY `idx_items_stock_qty`  (`stock_qty`),
    KEY `idx_items_created_at` (`created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Fullstock smartphone catalog for PhoneVault';


-- ============================================================
--  TABLE: stock_logs
--  Audit trail for all stock adjustments, restocks, and sales.
-- ============================================================
CREATE TABLE IF NOT EXISTS `stock_logs` (
    `id`             INT            NOT NULL AUTO_INCREMENT,
    `item_id`        INT            NOT NULL,
    `admin_username` VARCHAR(50)    NOT NULL DEFAULT 'admin',
    `action_type`    ENUM('restock', 'sale', 'adjustment', 'initial') NOT NULL DEFAULT 'adjustment',
    `qty_change`     INT            NOT NULL,
    `resulting_qty`  INT            NOT NULL,
    `notes`          VARCHAR(255)   NULL,
    `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_stock_logs_item_id`    (`item_id`),
    KEY `idx_stock_logs_created_at` (`created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Stock movement audit logs for PhoneVault';


-- ============================================================
--  SEED DATA — Default Admin Account
--  username : admin
--  password : admin123
-- ============================================================
INSERT IGNORE INTO `admins`
    (`username`, `password`, `full_name`, `email`, `role`)
VALUES (
    'admin',
    '$2y$10$cBoq73wpKK/lgLVf32bDxOtqOy7WWrDg9MjfEDStdMSumh6n3MosK',
    'System Administrator',
    'admin@phonevault.local',
    'Superadmin'
);


-- ============================================================
--  SEED DATA — Sample Fullstock Smartphone Inventory
-- ============================================================
INSERT IGNORE INTO `items` (`name`, `brand`, `sku`, `description`, `price`, `cost_price`, `stock_qty`, `min_stock`) VALUES
('Samsung Galaxy S24 Ultra',   'Samsung', 'PV-SAM-001', '200MP camera, Snapdragon 8 Gen 3, 12GB RAM, 256GB storage, 5000mAh battery',          72990.00, 56900.00, 18, 5),
('Apple iPhone 15 Pro Max',    'Apple',   'PV-APL-002', 'A17 Pro chip, 48MP ProRAW camera, titanium frame, 256GB, iOS 17',                       89990.00, 71500.00, 12, 5),
('Google Pixel 8 Pro',         'Google',  'PV-GOOG-003','Google Tensor G3, 50MP camera, 12GB RAM, 128GB, 7 years of Android updates',            54990.00, 42000.00, 8,  4),
('Xiaomi 14 Ultra',            'Xiaomi',  'PV-MI-004',  '1-inch Leica camera sensor, Snapdragon 8 Gen 3, 16GB RAM, 512GB',                       64990.00, 49900.00, 6,  3),
('OnePlus 12',                 'OnePlus', 'PV-1PL-005', 'Snapdragon 8 Gen 3, Hasselblad camera, 100W SuperVOOC charging, 256GB',                  44990.00, 34500.00, 14, 5),
('Samsung Galaxy A55 5G',      'Samsung', 'PV-SAM-006', 'Exynos 1480, 50MP OIS camera, 8GB RAM, 128GB, IP67 rating',                             19990.00, 14900.00, 25, 8),
('Realme GT 6',                'Realme',  'PV-RME-007', 'Snapdragon 8s Gen 3, 50MP Sony camera, 5500mAh, 120W charging',                         24990.00, 18500.00, 11, 4),
('Vivo V30 Pro',               'Vivo',    'PV-VVO-008', 'Zeiss optics, Dimensity 8200, 8GB RAM, 256GB, 80W FlashCharge',                         21990.00, 16200.00, 9,  4),
('POCO X6 Pro',                'POCO',    'PV-PCO-009', 'Dimensity 8300-Ultra, 64MP camera, 12GB RAM, 256GB, 67W turbo charging',                 14990.00, 11000.00, 22, 6),
('Tecno Spark 20 Pro+',        'Tecno',   'PV-TEC-010', '6.78" FHD+ display, Helio G99, 8GB RAM, 256GB, 5000mAh, 18MP selfie',                    7490.00,  5500.00, 30, 8);
