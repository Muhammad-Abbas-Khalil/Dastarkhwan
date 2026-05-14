-- ============================================
--  DASTARKHWAN - Database Schema
--  File: database/schema.sql
--  Run this in phpMyAdmin or MySQL CLI
-- ============================================

CREATE DATABASE IF NOT EXISTS `dastarkhwan`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dastarkhwan`;

-- ---------- Users ----------
CREATE TABLE IF NOT EXISTS `users` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY,
    `name`             VARCHAR(100)  NOT NULL,
    `email`            VARCHAR(150)  NOT NULL UNIQUE,
    `password`         VARCHAR(255)  NOT NULL,
    `role`             ENUM('donor','receiver','admin') NOT NULL DEFAULT 'donor',
    `phone`            VARCHAR(20)   NOT NULL,
    `is_verified`      TINYINT(1)    NOT NULL DEFAULT 0,

    -- Receiver-specific verification fields
    `receiver_type`    ENUM('ngo','individual') DEFAULT NULL,
    `org_name`         VARCHAR(200)  DEFAULT NULL,
    `org_address`      VARCHAR(255)  DEFAULT NULL,
    `reg_number`       VARCHAR(100)  DEFAULT NULL,
    `cnic_number`      VARCHAR(15)   DEFAULT NULL,
    `verification_doc` VARCHAR(255)  DEFAULT NULL,

    `created_at`       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Food Listings ----------
CREATE TABLE IF NOT EXISTS `food_listings` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `donor_id`    INT           NOT NULL,
    `title`       VARCHAR(200)  NOT NULL,
    `quantity`    INT           NOT NULL DEFAULT 1,
    `location`    VARCHAR(255)  NOT NULL,
    `expiry_time` DATETIME      NOT NULL,
    `status`      ENUM('available','claimed','picked_up','delivered') NOT NULL DEFAULT 'available',
    `claimed_by`  INT           DEFAULT NULL,
    `otp_code`    INT           DEFAULT NULL,
    `proof_image` VARCHAR(255)  DEFAULT NULL,
    `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (`donor_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`claimed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Seed: Admin Account ----------
-- Password: password (hashed with password_hash)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `phone`, `is_verified`)
VALUES (
    'Admin',
    'admin@dastarkhwan.pk',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    '03001234567',
    1
);

-- ============================================
--  MIGRATION: If you already have the old schema,
--  run these ALTER statements instead:
-- ============================================
-- ALTER TABLE `users` ADD COLUMN `receiver_type`    ENUM('ngo','individual') DEFAULT NULL AFTER `is_verified`;
-- ALTER TABLE `users` ADD COLUMN `org_name`         VARCHAR(200)  DEFAULT NULL AFTER `receiver_type`;
-- ALTER TABLE `users` ADD COLUMN `org_address`      VARCHAR(255)  DEFAULT NULL AFTER `org_name`;
-- ALTER TABLE `users` ADD COLUMN `reg_number`       VARCHAR(100)  DEFAULT NULL AFTER `org_address`;
-- ALTER TABLE `users` ADD COLUMN `cnic_number`      VARCHAR(15)   DEFAULT NULL AFTER `reg_number`;
-- ALTER TABLE `users` ADD COLUMN `verification_doc` VARCHAR(255)  DEFAULT NULL AFTER `cnic_number`;
