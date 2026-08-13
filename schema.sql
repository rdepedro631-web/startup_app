-- ============================================================
--  schema.sql — PhoneVault Database Schema
--  Database : startup_db
--  Charset  : utf8mb4 / utf8mb4_unicode_ci
--  Engine   : InnoDB
-- ============================================================
--  Usage:
--    mysql -u root -p < schema.sql
--  Or import via phpMyAdmin / Laragon's HeidiSQL.
-- ============================================================

-- ------------------------------------------------------------
-- 1. Database
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `startup_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `startup_db`;

-- ------------------------------------------------------------
-- 2. admins — Admin / back-office user accounts
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id`         INT            NOT NULL AUTO_INCREMENT,
    `username`   VARCHAR(50)    NOT NULL,
    `password`   VARCHAR(255)   NOT NULL          COMMENT 'bcrypt hash',
    `full_name`  VARCHAR(100)   NOT NULL DEFAULT  'System Administrator',
    `email`      VARCHAR(100)   NOT NULL DEFAULT  'admin@phonevault.local',
    `role`       VARCHAR(50)    NOT NULL DEFAULT  'Superadmin',
    `created_at` TIMESTAMP      NOT NULL DEFAULT  CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`),
    UNIQUE KEY `uq_admins_email`    (`email`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Back-office administrator accounts';

-- ------------------------------------------------------------
-- 3. items — Smartphone / product catalog
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `items` (
    `id`          INT             NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(150)    NOT NULL                COMMENT 'Device model name',
    `description` TEXT                                    COMMENT 'Specs, features, notes',
    `price`       DECIMAL(10, 2)  NOT NULL DEFAULT 0.00   COMMENT 'Unit price in PHP (PHP)',
    `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                           ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_items_price`      (`price`),
    KEY `idx_items_created_at` (`created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Smartphone inventory catalog';

-- ------------------------------------------------------------
-- 4. Seed Data — Default admin account
--    username : admin
--    password : admin123  (bcrypt hash below)
--
--    Change this password immediately after first login!
-- ------------------------------------------------------------
INSERT IGNORE INTO `admins`
    (`username`, `password`, `full_name`, `email`, `role`)
VALUES
    (
        'admin',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'System Administrator',
        'admin@phonevault.local',
        'Superadmin'
    );

-- ============================================================
--  End of schema.sql
-- ============================================================
