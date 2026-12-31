-- QR Code Generator Database (MySQL 5.6+ / MariaDB 10.x)
-- Select your database first, then import.
-- WARNING: this DROPS and recreates the tables below (existing data is lost).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `security_logs`;
DROP TABLE IF EXISTS `file_uploads`;
DROP TABLE IF EXISTS `backup_logs`;
DROP TABLE IF EXISTS `error_logs`;
DROP TABLE IF EXISTS `site_analytics`;
DROP TABLE IF EXISTS `admin_users`;
DROP TABLE IF EXISTS `qr_statistics`;
DROP TABLE IF EXISTS `seo_settings`;
DROP TABLE IF EXISTS `settings`;

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(191) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Professional QR Code Generator'),
('site_description', 'Create stunning and customizable high-quality QR codes in seconds! Professional QR code generator with logos, colors, and frames.'),
('site_logo', ''),
('header_color', '#5D5CDE'),
('footer_color', '#2c3e50'),
('footer_copyright', '© 2025 Professional QR Code Generator. All Rights Reserved.'),
('contact_email', 'msa.masum.bd@gmail.com'),
('contact_phone', '+974-66489944'),
('enable_analytics', '1'),
('maintenance_mode', '0');

-- --------------------------------------------------------

--
-- Table structure for table `seo_settings`
--

CREATE TABLE `seo_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `google_analytics` varchar(255) DEFAULT NULL,
  `google_verification` varchar(255) DEFAULT NULL,
  `bing_verification` varchar(255) DEFAULT NULL,
  `facebook_pixel` varchar(255) DEFAULT NULL,
  `facebook_app_id` varchar(255) DEFAULT NULL,
  `twitter_site` varchar(255) DEFAULT NULL,
  `favicon_path` varchar(255) DEFAULT NULL,
  `og_image_path` varchar(255) DEFAULT NULL,
  `twitter_image_path` varchar(255) DEFAULT NULL,
  `robots_content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `seo_settings`
--

INSERT INTO `seo_settings` (`meta_title`, `meta_description`, `meta_keywords`, `robots_content`) VALUES
('QR Code Generator | Create Your Free QR Codes',
'Professional QR Code Generator for URL, vCard, WiFi, Email, SMS, Phone numbers. Add logo, colors, frames, and download in high print quality. Get your free QR Codes now.',
'qr code generator, free qr code generator, create qr code online, qr code tool, generate qr code, professional qr codes, custom qr code, qr code with logo',
'User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /includes/\nDisallow: /logs/\nSitemap: https://create-qrcode.rf.gd/sitemap.xml');

-- --------------------------------------------------------

--
-- Table structure for table `qr_statistics`
--

CREATE TABLE `qr_statistics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `qr_type` enum('url','vcard','email','text','wifi','phone','sms') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_qr_type` (`qr_type`),
  KEY `idx_type_date` (`qr_type`,`created_at`),
  KEY `idx_country_date` (`country`,`created_at`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_country` (`country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `login_attempts` int DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`username`, `email`, `password`, `is_active`) VALUES
('QRCG', 'msa.masum.bd@gmail.com', '$2y$10$VfXVNSa9kSbpCbqdDVa4ref29hDJuFUcod76.KV/F/SJue7NNeoYm', 1);

-- IMPORTANT: change the admin password after first login.

-- --------------------------------------------------------

--
-- Table structure for table `site_analytics`
--

CREATE TABLE `site_analytics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_url` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `referer` varchar(500) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `visit_date` date DEFAULT NULL,
  `visit_time` time DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_visit_date` (`visit_date`),
  KEY `idx_date_page` (`visit_date`,`page_url`(100)),
  KEY `idx_page_url` (`page_url`(191)),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_country` (`country`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `error_logs`
--

CREATE TABLE `error_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `error_type` varchar(50) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `line_number` int DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `request_uri` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_error_type` (`error_type`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_ip_address` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE `backup_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `backup_type` enum('manual','automatic','scheduled') NOT NULL DEFAULT 'manual',
  `backup_file` varchar(255) DEFAULT NULL,
  `backup_size` bigint DEFAULT NULL,
  `status` enum('success','failed','in_progress') DEFAULT 'in_progress',
  `error_message` text DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`),
  KEY `fk_backup_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `file_uploads`
--

CREATE TABLE `file_uploads` (
  `id` int NOT NULL AUTO_INCREMENT,
  `original_name` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` bigint NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT 'general',
  `uploaded_by` int DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `is_active` tinyint DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_file_name` (`file_name`(191)),
  KEY `idx_category` (`category`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_is_active` (`is_active`),
  KEY `fk_uploaded_by` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_type` varchar(50) NOT NULL,
  `severity` enum('low','medium','high','critical') DEFAULT 'medium',
  `description` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `request_uri` varchar(500) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `additional_data` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_event_type` (`event_type`),
  KEY `idx_severity` (`severity`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
ALTER TABLE `backup_logs`
  ADD CONSTRAINT `fk_backup_created_by` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL;

ALTER TABLE `file_uploads`
  ADD CONSTRAINT `fk_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL;

ALTER TABLE `security_logs`
  ADD CONSTRAINT `fk_security_user_id` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;