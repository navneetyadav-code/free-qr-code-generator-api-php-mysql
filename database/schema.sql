CREATE DATABASE IF NOT EXISTS `qr_code_manager` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `qr_code_manager`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `company_name` VARCHAR(190) DEFAULT NULL,
  `timezone` VARCHAR(64) NOT NULL DEFAULT 'UTC',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified_at` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qr_codes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(190) NOT NULL,
  `slug` VARCHAR(190) NOT NULL,
  `type` ENUM('static', 'dynamic') NOT NULL DEFAULT 'dynamic',
  `qr_type` ENUM('url', 'text', 'wifi', 'vcard', 'email', 'sms') NOT NULL DEFAULT 'url',
  `dynamic_token` VARCHAR(64) DEFAULT NULL,
  `destination_url` TEXT DEFAULT NULL,
  `payload` LONGTEXT NOT NULL,
  `meta_data` LONGTEXT DEFAULT NULL,
  `foreground_color` VARCHAR(7) NOT NULL DEFAULT '#111827',
  `background_color` VARCHAR(7) NOT NULL DEFAULT '#ffffff',
  `size` INT NOT NULL DEFAULT 320,
  `margin` INT NOT NULL DEFAULT 10,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `png_path` VARCHAR(255) NOT NULL,
  `svg_path` VARCHAR(255) NOT NULL,
  `pdf_path` VARCHAR(255) DEFAULT NULL,
  `password_hash` VARCHAR(255) DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `custom_domain` VARCHAR(190) DEFAULT NULL,
  `short_url` VARCHAR(255) DEFAULT NULL,
  `scan_notify_email` VARCHAR(190) DEFAULT NULL,
  `scan_notify_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `verification_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `verification_token` VARCHAR(64) DEFAULT NULL,
  `last_scanned_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qr_codes_dynamic_token_unique` (`dynamic_token`),
  UNIQUE KEY `qr_codes_verification_token_unique` (`verification_token`),
  KEY `qr_codes_user_id_index` (`user_id`),
  KEY `qr_codes_type_index` (`type`),
  KEY `qr_codes_qr_type_index` (`qr_type`),
  CONSTRAINT `qr_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `qr_code_id` BIGINT UNSIGNED NOT NULL,
  `scan_token` VARCHAR(64) DEFAULT NULL,
  `ip_address` VARCHAR(64) NOT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `browser` VARCHAR(120) DEFAULT NULL,
  `os_name` VARCHAR(120) DEFAULT NULL,
  `device_type` VARCHAR(32) DEFAULT 'Desktop',
  `country_name` VARCHAR(120) DEFAULT NULL,
  `city_name` VARCHAR(120) DEFAULT NULL,
  `referrer` VARCHAR(255) DEFAULT NULL,
  `scanned_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `scans_qr_code_id_index` (`qr_code_id`),
  KEY `scans_scanned_at_index` (`scanned_at`),
  KEY `scans_device_type_index` (`device_type`),
  CONSTRAINT `scans_qr_code_id_foreign` FOREIGN KEY (`qr_code_id`) REFERENCES `qr_codes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(120) NOT NULL,
  `setting_value` LONGTEXT DEFAULT NULL,
  `autoload` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_keys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `key_prefix` VARCHAR(20) NOT NULL,
  `key_hash` CHAR(64) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_used_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_keys_hash_unique` (`key_hash`),
  KEY `api_keys_user_id_index` (`user_id`),
  CONSTRAINT `api_keys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`, `autoload`, `updated_at`)
VALUES
  ('saas_brand_name', 'QR Control Center', 1, NOW()),
  ('default_custom_domain', '', 1, NOW()),
  ('footer_text', 'QR operations made simple', 1, NOW()),
  ('allow_public_registration', '1', 1, NOW())
ON DUPLICATE KEY UPDATE
  `setting_value` = VALUES(`setting_value`),
  `autoload` = VALUES(`autoload`),
  `updated_at` = VALUES(`updated_at`);
