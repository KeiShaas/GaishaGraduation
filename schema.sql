-- Schema Database Gaisha Graduate Booking System
-- Charset: utf8mb4

DROP DATABASE IF EXISTS `gaisha_graduate`;
CREATE DATABASE `gaisha_graduate`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `gaisha_graduate`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'crew', 'customer') NOT NULL DEFAULT 'customer',
  `whatsapp` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `packages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `summary_spec` VARCHAR(160) NOT NULL,
  `base_price` INT UNSIGNED NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 90,
  `edited_photos_count` SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  `video_duration_sec` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `photographers_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `videographers_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `preview_image` VARCHAR(255) NOT NULL DEFAULT 'assets/img/package-preview.svg',
  `is_recommended` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_packages_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `addons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `price` INT UNSIGNED NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `schedule_slots` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slot_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `period_label` VARCHAR(30) NOT NULL,
  `total_crew_teams` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `is_manual_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slot_date_time` (`slot_date`, `start_time`),
  KEY `idx_slot_date` (`slot_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(30) NOT NULL,
  `package_id` INT UNSIGNED NOT NULL,
  `slot_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(100) NOT NULL DEFAULT 'Wisudawan Gaisha',
  `whatsapp` VARCHAR(20) NOT NULL,
  `campus_meeting_point` VARCHAR(200) NOT NULL,
  `location_type` ENUM('internal', 'external') NOT NULL DEFAULT 'internal',
  `external_location_flag` TINYINT(1) NOT NULL DEFAULT 0,
  `transport_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_price` INT UNSIGNED NOT NULL,
  `addons_total` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_price` INT UNSIGNED NOT NULL,
  `payment_scheme` ENUM('dp', 'full') NOT NULL DEFAULT 'dp',
  `unique_code` SMALLINT UNSIGNED NOT NULL,
  `payable_amount` INT UNSIGNED NOT NULL,
  `payment_status` ENUM('PENDING', 'DP_PAID', 'FULLY_PAID', 'EXPIRED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
  `soft_lock_expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_code` (`booking_code`),
  KEY `idx_booking_status` (`payment_status`),
  KEY `idx_booking_slot` (`slot_id`),
  KEY `idx_booking_wa` (`whatsapp`),
  CONSTRAINT `fk_bookings_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_slot` FOREIGN KEY (`slot_id`) REFERENCES `schedule_slots` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `booking_addons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `addon_id` INT UNSIGNED NOT NULL,
  `price_at_booking` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ba_booking` (`booking_id`),
  CONSTRAINT `fk_ba_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ba_addon` FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_confirmations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `proof_image_path` VARCHAR(255) NOT NULL,
  `sender_note` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('waiting', 'verified', 'rejected') NOT NULL DEFAULT 'waiting',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `verified_by` INT UNSIGNED DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pc_booking` (`booking_id`),
  KEY `idx_pc_status` (`status`),
  CONSTRAINT `fk_pc_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pc_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consultation_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_token` VARCHAR(64) NOT NULL,
  `sender` ENUM('ai', 'user') NOT NULL,
  `message` TEXT NOT NULL,
  `recommended_package_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cl_session` (`session_token`),
  CONSTRAINT `fk_cl_package` FOREIGN KEY (`recommended_package_id`) REFERENCES `packages` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
