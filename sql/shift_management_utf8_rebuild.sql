-- UTF-8 safe rebuild script for the shift management system
-- Import this file directly into the existing database from phpMyAdmin.
-- The selected database in phpMyAdmin must already exist.

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET collation_connection = utf8mb4_unicode_ci;

USE `shiftgue_shift_system`;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `shift_assignments`;
DROP TABLE IF EXISTS `leaves`;
DROP TABLE IF EXISTS `backups`;
DROP TABLE IF EXISTS `employees`;
DROP TABLE IF EXISTS `supervisors`;
DROP TABLE IF EXISTS `shifts`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `password_text` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','supervisor','employee') DEFAULT 'employee',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shifts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shift_code` varchar(50) NOT NULL,
  `shift_name` varchar(100) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `days_off` varchar(50) DEFAULT 'Friday,Saturday',
  `shift_type` enum('morning','evening','night','flexible') DEFAULT 'morning',
  `line` enum('line1','line2','both') DEFAULT 'both',
  `capacity` int(11) DEFAULT 5,
  `reg_open_time` time DEFAULT NULL,
  `reg_close_time` time DEFAULT NULL,
  `color` varchar(7) DEFAULT '#2563eb',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `shift_code` (`shift_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supervisors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `supervisor_code` varchar(50) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `employees_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `supervisor_code` (`supervisor_code`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `employee_code` varchar(50) NOT NULL,
  `line1` tinyint(1) DEFAULT 0,
  `line2` tinyint(1) DEFAULT 0,
  `max_shifts_per_day` tinyint(1) DEFAULT 1,
  `department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive','on_leave') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_code` (`employee_code`),
  KEY `user_id` (`user_id`),
  KEY `supervisor_id` (`supervisor_id`),
  CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `backups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  `backup_type` enum('full','database','files') DEFAULT 'full',
  `backup_date` datetime NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` enum('completed','failed','in_progress') DEFAULT 'completed',
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `backups_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leaves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `leave_type` enum('annual','sick','emergency','maternity','paternity','unpaid') DEFAULT 'annual',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  KEY `approved_by` (`approved_by`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `leaves_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leaves_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leaves_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shift_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `shift_id` int(11) NOT NULL,
  `shift_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('scheduled','attended','absent','leave') DEFAULT 'scheduled',
  `note` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_shift` (`employee_id`,`shift_id`,`shift_date`),
  KEY `shift_id` (`shift_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `shift_assignments_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shift_assignments_ibfk_2` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shift_assignments_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `action_type` enum('login','logout','create','update','delete','view','export','backup') DEFAULT 'view',
  `module` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password`, `password_text`, `full_name`, `phone`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', '0500000000@example.com', '$2y$10$AjeNDIEUPNTQ4jEUVSjwzeJFX89mtLe9axrOQhxh56Q1zuFrfVS5i', NULL, 'المالك', '0500000000', 'admin', 'active', '2026-07-15 00:10:13', '2026-07-15 00:10:13'),
(4, '0453652178', '0453652178@shift.local', '$2y$10$dWWsjBIOMO8N8LvPUrUu5.nJJOFl2hDcI4dpwa4Y8O/j1ELoDLjCy', '2005', 'Abdullah Reda', '0453652178', 'employee', 'active', '2026-07-15 00:15:22', '2026-07-15 00:15:22'),
(9, '0590899569', '0590899569@example.com', '$2y$10$eBDSr.EPkhBLrutJm6guTedp54HjGjGPj7DMWIJkXTDRimhpcouSq', NULL, 'متعب العصيمي', '0590899569', 'supervisor', 'active', '2026-07-14 22:11:31', '2026-07-14 22:11:31'),
(17, '0507716702', '0507716702@example.com', '$2y$10$CtMBAFCcmGV8K4zQdhoFo.5st7vUeIwvQVIrHVQVp.tiV5QSUYnOG', NULL, 'هاني العامري', '0507716702', 'employee', 'active', '2026-07-14 22:11:31', '2026-07-14 22:11:31'),
(18, '0508910525', '0508910525@example.com', '$2y$10$C2kg3pDWHxuDKeDF0k6A/OU0zWooP4uCZqxO5tPH3e20j/aKdQE3G', NULL, 'سليمان السهلي', '0508910525', 'employee', 'active', '2026-07-14 22:11:31', '2026-07-14 22:11:31');

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'نظام إدارة الشيفتات', 'اسم الموقع', '2026-07-15 00:10:14', '2026-07-15 00:10:14'),
(2, 'timezone', 'Africa/Cairo', 'المنطقة الزمنية', '2026-07-15 00:10:14', '2026-07-15 00:10:14'),
(3, 'date_format', 'Y-m-d', 'تنسيق التاريخ', '2026-07-15 00:10:14', '2026-07-15 00:10:14'),
(4, 'time_format', 'H:i', 'تنسيق الوقت', '2026-07-15 00:10:14', '2026-07-15 00:10:14'),
(5, 'default_shift', '1', 'الشيفت الافتراضي', '2026-07-15 00:10:14', '2026-07-15 00:10:14'),
(6, 'work_days', 'Sunday,Monday,Tuesday,Wednesday,Thursday', 'أيام العمل', '2026-07-15 00:10:14', '2026-07-15 00:10:14'),
(7, 'leave_balance', '21', 'رصيد الإجازات السنوي', '2026-07-15 00:10:14', '2026-07-15 00:10:14');

INSERT INTO `shifts` (`id`, `shift_code`, `shift_name`, `start_time`, `end_time`, `break_start`, `break_end`, `days_off`, `shift_type`, `line`, `capacity`, `reg_open_time`, `reg_close_time`, `color`, `is_open`, `created_at`, `updated_at`) VALUES
(1, 'SFT__2dad07', 'احتياط', '07:00:00', '15:00:00', NULL, NULL, 'Sunday,Monday,Tuesday,Wednesday,Thursday,Saturday', 'flexible', 'line1', 15, '05:00:00', '15:00:00', '#2563eb', 1, '2026-07-14 21:07:30', '2026-07-14 21:12:53'),
(2, 'SFT__1410ab', 'الاول', '07:31:00', '09:30:00', NULL, NULL, 'Sunday,Monday,Tuesday,Wednesday,Thursday,Saturday', 'morning', 'line1', 10, '05:00:00', '08:30:00', '#2563eb', 1, '2026-07-14 21:10:25', '2026-07-14 21:10:25'),
(3, 'SFT__4457d5', 'الثاني', '09:30:00', '11:45:00', NULL, NULL, 'Sunday,Monday,Tuesday,Wednesday,Thursday,Saturday', 'morning', 'line1', 10, '05:00:00', '10:30:00', '#2563eb', 1, '2026-07-14 21:11:32', '2026-07-14 21:11:32'),
(4, 'SFT__aa11d1', 'الثالث', '13:00:00', '15:00:00', NULL, NULL, 'Sunday,Monday,Tuesday,Wednesday,Thursday,Saturday', 'evening', 'line1', 10, '05:00:00', '14:00:00', '#2563eb', 1, '2026-07-14 21:12:26', '2026-07-15 01:49:45');

INSERT INTO `supervisors` (`id`, `user_id`, `supervisor_code`, `department`, `position`, `hire_date`, `employees_count`, `status`, `created_at`, `updated_at`) VALUES
(2, 9, 'SUP240', NULL, NULL, NULL, 0, 'active', '2026-07-14 22:11:31', '2026-07-14 22:11:31');

INSERT INTO `employees` (`id`, `user_id`, `employee_code`, `line1`, `line2`, `max_shifts_per_day`, `department`, `position`, `hire_date`, `salary`, `supervisor_id`, `status`, `created_at`, `updated_at`) VALUES
(246, NULL, '', 0, 0, 1, NULL, NULL, NULL, NULL, NULL, 'active', '2026-07-15 00:54:50', '2026-07-15 00:54:50'),
(248, 17, '3638', 1, 1, 2, NULL, NULL, NULL, NULL, NULL, 'active', '2026-07-14 22:11:31', '2026-07-14 22:11:31'),
(249, 18, '3506', 1, 1, 2, NULL, NULL, NULL, NULL, NULL, 'active', '2026-07-14 22:11:31', '2026-07-14 22:11:31');

INSERT INTO `backups` (`id`, `file_name`, `file_path`, `file_size`, `backup_type`, `backup_date`, `created_by`, `status`, `note`, `created_at`) VALUES
(1, 'backup_2026-07-14_20-56-16.json', '../backups/backup_2026-07-14_20-56-16.json', '17069 bytes', 'database', '2026-07-14 20:56:16', 1, 'completed', NULL, '2026-07-14 17:56:16');

INSERT INTO `leaves` (`id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `total_days`, `reason`, `status`, `approved_by`, `approved_date`, `created_by`, `created_at`, `updated_at`) VALUES
(4, 248, 'annual', '2026-07-15', '2026-07-15', 1, 'مساحه', 'pending', NULL, NULL, 17, '2026-07-15 02:47:16', '2026-07-15 02:47:16');

INSERT INTO `shift_assignments` (`id`, `employee_id`, `shift_id`, `shift_date`, `start_time`, `end_time`, `status`, `note`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 248, 2, '2026-07-15', '07:31:00', '09:30:00', 'scheduled', NULL, 17, '2026-07-15 02:01:53', '2026-07-15 02:01:53');

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `action_type`, `module`, `created_at`) VALUES
(1, 1, 'إضافة شيفت', 'تم إضافة شيفت جديد: الاول', '::1', 'Mozilla/5.0', 'create', 'shifts', '2026-07-15 00:12:30'),
(2, 1, 'تعديل شيفت', 'تم تعديل الشيفت: الاول', '::1', 'Mozilla/5.0', 'update', 'shifts', '2026-07-15 00:13:25'),
(3, 1, 'إغلاق التسجيل', 'تم إغلاق التسجيل للشيفت: الاول', '::1', 'Mozilla/5.0', 'update', 'shifts', '2026-07-15 00:13:59'),
(4, 1, 'فتح التسجيل', 'تم فتح التسجيل للشيفت: الاول', '::1', 'Mozilla/5.0', 'update', 'shifts', '2026-07-15 00:14:03'),
(5, 1, 'إضافة موظف', 'تم إضافة موظف جديد: Abdullah Reda', '::1', 'Mozilla/5.0', 'create', 'employees', '2026-07-15 00:15:22'),
(6, 1, 'إضافة مشرف', 'تم إضافة مشرف جديد: محمد', '::1', 'Mozilla/5.0', 'create', 'supervisors', '2026-07-15 00:15:52'),
(7, 1, 'تحديث خطوط الموظف', 'تم تحديث خطوط الموظف ID=1', '::1', 'Mozilla/5.0', 'update', 'employees', '2026-07-15 00:23:22'),
(8, 1, 'تم تسجيل الخروج', 'قام مدير النظام بتسجيل الخروج', '::1', 'Mozilla/5.0', 'logout', NULL, '2026-07-15 00:23:28'),
(9, 4, 'تم تسجيل الدخول', 'قام Abdullah Reda بتسجيل الدخول', '::1', 'Mozilla/5.0', 'login', NULL, '2026-07-15 00:23:35'),
(10, 4, 'تم تسجيل الخروج', 'قام Abdullah Reda بتسجيل الخروج', '::1', 'Mozilla/5.0', 'logout', NULL, '2026-07-15 00:23:52'),
(11, 1, 'تم تسجيل الدخول', 'قام مدير النظام بتسجيل الدخول', '::1', 'Mozilla/5.0', 'login', NULL, '2026-07-15 00:23:58'),
(12, 1, 'تم تسجيل الدخول', 'قام مدير النظام بتسجيل الدخول', '::1', 'Mozilla/5.0', 'login', NULL, '2026-07-15 00:28:42'),
(24, 1, 'استعادة نسخة احتياطية', 'تم استعادة نسخة احتياطية JSON من خلال رفع ملف: backup_2026-07-14.json', '::1', 'Mozilla/5.0', 'backup', 'backups', '2026-07-15 00:54:50'),
(25, 1, 'حذف شيفت', 'تم حذف الشيفت: ', '::1', 'Mozilla/5.0', 'delete', 'shifts', '2026-07-15 00:56:12'),
(26, 1, 'إنشاء نسخة احتياطية', 'تم إنشاء نسخة احتياطية JSON: backup_2026-07-14_20-56-16.json', '::1', 'Mozilla/5.0', 'backup', NULL, '2026-07-15 00:56:16'),
(29, 1, 'استعادة نسخة احتياطية', 'تم استعادة نسخة احتياطية JSON من خلال رفع ملف: backup_2026-07-14_20-58-17.json', '41.235.41.213', 'Mozilla/5.0', 'backup', 'backups', '2026-07-14 20:58:38');

-- Optional: create the same schema in the original dump database name for compatibility
USE `shiftgue_shift_system`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `password_text` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','supervisor','employee') DEFAULT 'employee',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shifts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shift_code` varchar(50) NOT NULL,
  `shift_name` varchar(100) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `days_off` varchar(50) DEFAULT 'Friday,Saturday',
  `shift_type` enum('morning','evening','night','flexible') DEFAULT 'morning',
  `line` enum('line1','line2','both') DEFAULT 'both',
  `capacity` int(11) DEFAULT 5,
  `reg_open_time` time DEFAULT NULL,
  `reg_close_time` time DEFAULT NULL,
  `color` varchar(7) DEFAULT '#2563eb',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `shift_code` (`shift_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `supervisors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `supervisor_code` varchar(50) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `employees_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `supervisor_code` (`supervisor_code`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `employee_code` varchar(50) NOT NULL,
  `line1` tinyint(1) DEFAULT 0,
  `line2` tinyint(1) DEFAULT 0,
  `max_shifts_per_day` tinyint(1) DEFAULT 1,
  `department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive','on_leave') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_code` (`employee_code`),
  KEY `user_id` (`user_id`),
  KEY `supervisor_id` (`supervisor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  `backup_type` enum('full','database','files') DEFAULT 'full',
  `backup_date` datetime NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` enum('completed','failed','in_progress') DEFAULT 'completed',
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leaves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `leave_type` enum('annual','sick','emergency','maternity','paternity','unpaid') DEFAULT 'annual',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_date` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shift_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `shift_id` int(11) NOT NULL,
  `shift_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('scheduled','attended','absent','leave') DEFAULT 'scheduled',
  `note` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `action_type` enum('login','logout','create','update','delete','view','export','backup') DEFAULT 'view',
  `module` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
