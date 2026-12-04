-- KISMEC Certificate Management & Generation System
-- MySQL 5.7.x+ Compatible Schema (InnoDB, utf8mb4)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00";

CREATE DATABASE IF NOT EXISTS `kismec_cert`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kismec_cert`;

-- --------------------------------------------------------
-- 1. Users Table (Super Admin & Admin/Staff)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin', 'admin') NOT NULL DEFAULT 'admin',
  `permissions` TEXT NULL COMMENT 'JSON array of module permissions for admin/staff',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Participants Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `participants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(160) NOT NULL,
  `ic_number` VARCHAR(30) NOT NULL,
  `ic_number_normalized` VARCHAR(20) NOT NULL,
  `phone` VARCHAR(30) NULL,
  `email` VARCHAR(191) NULL,
  `education_status` VARCHAR(60) NULL,
  `field_of_study` VARCHAR(40) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_participants_ic_norm` (`ic_number_normalized`),
  KEY `idx_participants_name` (`full_name`),
  KEY `idx_participants_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Events Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_name` VARCHAR(200) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `description` TEXT NULL,
  `location` VARCHAR(191) NULL,
  `status` ENUM('Active', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Active',
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_dates` (`start_date`, `end_date`),
  KEY `idx_events_status` (`status`),
  KEY `fk_events_created_by` (`created_by`),
  CONSTRAINT `fk_events_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Attendance Table (Many-to-Many Events <-> Participants)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` INT UNSIGNED NOT NULL,
  `participant_id` INT UNSIGNED NOT NULL,
  `attendance_status` ENUM('Present', 'Absent') NOT NULL DEFAULT 'Absent',
  `attendance_date` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_event_participant` (`event_id`, `participant_id`),
  KEY `idx_attendance_status` (`attendance_status`),
  KEY `fk_attendance_participant` (`participant_id`),
  CONSTRAINT `fk_attendance_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Certificates Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `certificate_number` VARCHAR(64) NOT NULL,
  `participant_id` INT UNSIGNED NOT NULL,
  `event_id` INT UNSIGNED NOT NULL,
  `generated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `generated_by` INT UNSIGNED NULL,
  `pdf_path` VARCHAR(255) NULL,
  `template_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_certificates_number` (`certificate_number`),
  UNIQUE KEY `uq_certificates_participant_event` (`participant_id`, `event_id`),
  KEY `idx_certificates_generated_at` (`generated_at`),
  KEY `fk_certificates_event` (`event_id`),
  KEY `fk_certificates_generated_by` (`generated_by`),
  CONSTRAINT `fk_certificates_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_certificates_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_certificates_generated_by` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Download Tokens Table (Hashed Time-Limited Tokens)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `download_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `certificate_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_download_tokens_hash` (`token_hash`),
  KEY `idx_download_tokens_expires` (`expires_at`),
  KEY `fk_download_tokens_cert` (`certificate_id`),
  CONSTRAINT `fk_download_tokens_cert` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Notification Logs Table (Email & WhatsApp)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notification_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `participant_id` INT UNSIGNED NOT NULL,
  `certificate_id` INT UNSIGNED NOT NULL,
  `notification_type` ENUM('email', 'whatsapp') NOT NULL,
  `recipient` VARCHAR(191) NOT NULL,
  `status` ENUM('pending', 'sent', 'failed', 'unavailable') NOT NULL DEFAULT 'pending',
  `provider_response` TEXT NULL,
  `sent_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_type_status` (`notification_type`, `status`),
  KEY `idx_notif_cert_type` (`certificate_id`, `notification_type`),
  KEY `fk_notif_participant` (`participant_id`),
  CONSTRAINT `fk_notif_participant` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_certificate` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. System Settings Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Audit Logs Table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(80) NOT NULL,
  `module` VARCHAR(80) NOT NULL,
  `record_id` INT UNSIGNED NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_module_action` (`module`, `action`),
  KEY `idx_audit_created_at` (`created_at`),
  KEY `fk_audit_user` (`user_id`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Rate Limits Table (Public IC Lookup Protection)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rate_key` VARCHAR(128) NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` DATETIME NOT NULL,
  `blocked_until` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rate_limits_key` (`rate_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Default Seed Data
-- --------------------------------------------------------
-- Default Super Admin: superadmin / Admin@1234
-- Default Staff Admin: staff / Staff@1234
-- IMPORTANT: Change these passwords immediately after first login.
INSERT INTO `users` (`name`, `username`, `email`, `password`, `role`, `permissions`, `status`) VALUES
('KISMEC Super Administrator', 'superadmin', 'superadmin@kismec.org.my', '$2y$10$XAUhWKTd/WfUwA6K2LO7welkzFJb1m6DJtx17hmiQ1jBvU0g7FqwW', 'super_admin', '["events","participants","attendance","certificates","notifications","reports","users","settings","logs"]', 'active'),
('KISMEC Programme Staff', 'staff', 'staff@kismec.org.my', '$2y$10$ipTHofa5PxWfhL9eQrt6mevGOT.P6E.NuFv5FmoOXqPvBl4zv6ViS', 'admin', '["events","participants","attendance","certificates","notifications","reports"]', 'active')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('app_name', 'KISMEC Certificate Management System'),
('cert_prefix', 'KISMEC'),
('cert_year', '2026'),
('cert_sequence_pad', '6'),
('cert_heading', 'CERTIFICATE OF PARTICIPATION'),
('cert_subheading', 'This is to proudly certify that'),
('cert_body_text', 'has successfully participated in the programme'),
('cert_signatory_name', 'Ir. Ahmad Zaki bin Hassan'),
('cert_signatory_title', 'Executive Director, KISMEC'),
('cert_template_version', '1'),
('cert_border_color', '#0a2540'),
('cert_accent_color', '#1d4ed8'),
('mail_host', ''),
('mail_port', '587'),
('mail_username', ''),
('mail_password', ''),
('mail_encryption', 'tls'),
('mail_from_address', 'noreply@kismec.org.my'),
('mail_from_name', 'KISMEC Certificate Portal'),
('whatsapp_enabled', '0'),
('whatsapp_api_url', 'https://graph.facebook.com/v20.0'),
('whatsapp_access_token', ''),
('whatsapp_phone_number_id', ''),
('whatsapp_template_name', 'kismec_certificate_ready'),
('whatsapp_template_lang', 'en'),
('pdpa_notice', 'Personal data including IC numbers is collected and processed by KISMEC solely for programme attendance verification and digital certificate issuance in accordance with the Malaysian Personal Data Protection Act 2010 (PDPA).')
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);
