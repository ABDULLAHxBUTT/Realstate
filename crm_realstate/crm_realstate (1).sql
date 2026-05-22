-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 11, 2026 at 12:24 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `crm_realstate`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('working','break','completed') DEFAULT 'completed',
  `total_seconds` int(11) DEFAULT 0,
  `last_action_time` datetime DEFAULT NULL,
  `check_in` datetime DEFAULT NULL,
  `check_out` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `date`, `status`, `total_seconds`, `last_action_time`, `check_in`, `check_out`, `created_at`) VALUES
(1, 2, '2026-04-24', 'completed', 3277, '2026-04-24 20:39:01', '2026-04-24 17:42:39', '2026-04-24 20:39:01', '2026-04-24 15:42:39'),
(2, 5, '2026-04-24', 'completed', 2258, '2026-04-24 20:39:03', '2026-04-24 19:48:04', '2026-04-24 20:39:03', '2026-04-24 15:48:04'),
(3, 2, '2026-04-25', 'working', 6860, '2026-04-25 14:53:12', '2026-04-25 12:25:46', NULL, '2026-04-25 08:25:46'),
(4, 3, '2026-04-25', 'working', 0, '2026-04-25 12:27:47', '2026-04-25 12:27:47', NULL, '2026-04-25 08:27:47'),
(5, 4, '2026-04-25', 'working', 1477, '2026-04-25 12:53:04', '2026-04-25 12:28:21', NULL, '2026-04-25 08:28:21'),
(6, 5, '2026-04-25', 'working', 6307, '2026-04-25 14:14:31', '2026-04-25 12:29:23', NULL, '2026-04-25 08:29:23'),
(7, 2, '2026-04-29', 'working', 0, '2026-04-29 21:24:57', '2026-04-29 21:24:57', NULL, '2026-04-29 16:24:57'),
(8, 1, '2026-04-29', 'working', 0, '2026-04-29 21:25:00', '2026-04-29 21:25:00', NULL, '2026-04-29 16:25:00'),
(9, 2, '2026-05-01', 'completed', 484, '2026-05-01 17:05:06', '2026-05-01 16:26:57', '2026-05-01 17:05:06', '2026-05-01 11:26:57'),
(10, 5, '2026-05-01', 'working', 0, '2026-05-01 16:45:41', '2026-05-01 16:45:41', NULL, '2026-05-01 11:45:41');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` int(11) NOT NULL,
  `attendance_id` int(11) NOT NULL,
  `action` enum('check_in','break_start','break_end','check_out') NOT NULL,
  `action_time` datetime NOT NULL,
  `action_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`id`, `attendance_id`, `action`, `action_time`, `action_note`, `created_at`) VALUES
(1, 1, 'check_in', '2026-04-24 17:42:39', NULL, '2026-04-24 15:42:39'),
(2, 1, 'break_start', '2026-04-24 17:42:47', NULL, '2026-04-24 15:42:47'),
(3, 1, 'break_end', '2026-04-24 17:42:53', NULL, '2026-04-24 15:42:53'),
(4, 1, 'break_start', '2026-04-24 17:43:58', NULL, '2026-04-24 15:43:58'),
(5, 1, 'break_end', '2026-04-24 19:45:30', NULL, '2026-04-24 15:45:30'),
(6, 2, 'check_in', '2026-04-24 19:48:04', NULL, '2026-04-24 15:48:04'),
(7, 1, 'break_start', '2026-04-24 20:01:46', NULL, '2026-04-24 16:01:46'),
(8, 1, 'break_end', '2026-04-24 20:01:49', NULL, '2026-04-24 16:01:49'),
(9, 2, 'break_start', '2026-04-24 20:08:18', NULL, '2026-04-24 16:08:18'),
(10, 2, 'break_end', '2026-04-24 20:13:43', NULL, '2026-04-24 16:13:43'),
(11, 2, 'check_out', '2026-04-24 20:16:32', NULL, '2026-04-24 16:16:32'),
(12, 2, 'check_in', '2026-04-24 20:24:28', NULL, '2026-04-24 16:24:28'),
(13, 1, 'break_start', '2026-04-24 20:24:50', NULL, '2026-04-24 16:24:50'),
(14, 1, 'break_end', '2026-04-24 20:24:54', NULL, '2026-04-24 16:24:54'),
(15, 1, 'check_out', '2026-04-24 20:39:01', NULL, '2026-04-24 16:39:01'),
(16, 2, 'check_out', '2026-04-24 20:39:03', NULL, '2026-04-24 16:39:03'),
(17, 3, 'check_in', '2026-04-25 12:25:46', NULL, '2026-04-25 08:25:46'),
(18, 4, 'check_in', '2026-04-25 12:27:47', NULL, '2026-04-25 08:27:47'),
(19, 5, 'check_in', '2026-04-25 12:28:21', NULL, '2026-04-25 08:28:21'),
(20, 6, 'check_in', '2026-04-25 12:29:23', NULL, '2026-04-25 08:29:23'),
(21, 5, 'break_start', '2026-04-25 12:52:58', NULL, '2026-04-25 08:52:58'),
(22, 5, 'break_end', '2026-04-25 12:53:04', NULL, '2026-04-25 08:53:04'),
(23, 3, 'break_start', '2026-04-25 13:08:26', NULL, '2026-04-25 09:08:26'),
(24, 3, 'break_end', '2026-04-25 13:08:32', NULL, '2026-04-25 09:08:32'),
(25, 3, 'break_start', '2026-04-25 13:09:02', NULL, '2026-04-25 09:09:02'),
(26, 3, 'break_end', '2026-04-25 13:09:04', NULL, '2026-04-25 09:09:04'),
(27, 3, 'check_out', '2026-04-25 13:09:05', NULL, '2026-04-25 09:09:05'),
(28, 3, 'check_in', '2026-04-25 13:09:11', NULL, '2026-04-25 09:09:11'),
(29, 3, 'break_start', '2026-04-25 13:11:56', NULL, '2026-04-25 09:11:56'),
(30, 3, 'break_end', '2026-04-25 13:11:57', NULL, '2026-04-25 09:11:57'),
(31, 3, 'break_start', '2026-04-25 14:14:25', NULL, '2026-04-25 09:14:25'),
(32, 3, 'break_end', '2026-04-25 14:14:27', NULL, '2026-04-25 09:14:27'),
(33, 6, 'break_start', '2026-04-25 14:14:30', NULL, '2026-04-25 09:14:30'),
(34, 6, 'break_end', '2026-04-25 14:14:31', NULL, '2026-04-25 09:14:31'),
(35, 3, 'break_start', '2026-04-25 14:20:23', NULL, '2026-04-25 09:20:23'),
(36, 3, 'break_end', '2026-04-25 14:53:12', NULL, '2026-04-25 09:53:12'),
(37, 7, 'check_in', '2026-04-29 21:24:57', NULL, '2026-04-29 16:24:57'),
(38, 8, 'check_in', '2026-04-29 21:25:00', NULL, '2026-04-29 16:25:00'),
(39, 9, 'check_in', '2026-05-01 16:26:57', NULL, '2026-05-01 11:26:57'),
(40, 9, 'check_out', '2026-05-01 16:26:59', NULL, '2026-05-01 11:26:59'),
(41, 9, 'check_in', '2026-05-01 16:33:08', NULL, '2026-05-01 11:33:08'),
(42, 9, 'break_start', '2026-05-01 16:33:11', NULL, '2026-05-01 11:33:11'),
(43, 9, 'break_end', '2026-05-01 16:33:31', NULL, '2026-05-01 11:33:31'),
(44, 9, 'break_start', '2026-05-01 16:33:33', NULL, '2026-05-01 11:33:33'),
(45, 9, 'break_end', '2026-05-01 16:33:48', NULL, '2026-05-01 11:33:48'),
(46, 9, 'break_start', '2026-05-01 16:33:49', NULL, '2026-05-01 11:33:49'),
(47, 9, 'break_end', '2026-05-01 16:33:53', NULL, '2026-05-01 11:33:53'),
(48, 9, 'break_start', '2026-05-01 16:34:01', NULL, '2026-05-01 11:34:01'),
(49, 9, 'break_end', '2026-05-01 16:37:19', NULL, '2026-05-01 11:37:19'),
(50, 9, 'check_out', '2026-05-01 16:38:20', NULL, '2026-05-01 11:38:20'),
(51, 9, 'check_in', '2026-05-01 16:42:38', NULL, '2026-05-01 11:42:38'),
(52, 9, 'check_out', '2026-05-01 16:43:03', 'Auto checkout due to logout', '2026-05-01 11:43:03'),
(53, 9, 'check_in', '2026-05-01 16:45:27', NULL, '2026-05-01 11:45:27'),
(54, 10, 'check_in', '2026-05-01 16:45:41', NULL, '2026-05-01 11:45:41'),
(55, 9, 'break_start', '2026-05-01 16:51:49', NULL, '2026-05-01 11:51:49'),
(56, 9, 'check_out', '2026-05-01 17:05:06', 'Auto checkout due to logout', '2026-05-01 12:05:06');

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `source` varchar(100) DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `status` enum('New','Assigned','Contacted','Follow-up','Interested','Closed','Lost') DEFAULT 'New',
  `closing_amount` decimal(15,2) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `name`, `email`, `phone`, `source`, `requirements`, `status`, `closing_amount`, `assigned_to`, `created_at`, `updated_at`) VALUES
(15, 'rafaf', 'rafaf@gmail.com', '+971 23578415855', 'Website', 'fefw4f', 'Closed', 15000.00, 2, '2026-04-30 17:09:30', '2026-04-30 17:16:11'),
(16, 'gyuh', 'gyhh@gmail.com', '+971 32456445', 'Facebook', 'fefw4f', 'Lost', NULL, 2, '2026-04-30 17:09:41', '2026-04-30 17:22:13');

-- --------------------------------------------------------

--
-- Table structure for table `lead_history`
--

CREATE TABLE `lead_history` (
  `id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lead_history`
--

INSERT INTO `lead_history` (`id`, `lead_id`, `user_id`, `action`, `notes`, `created_at`) VALUES
(30, 15, 2, 'WhatsApp', 'fdasdasd', '2026-04-30 17:16:11'),
(31, 16, 2, 'WhatsApp', 'fdasdas', '2026-04-30 17:22:13');

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

CREATE TABLE `properties` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `developer` varchar(255) DEFAULT NULL,
  `project_name` varchar(255) DEFAULT NULL,
  `price_min` decimal(15,2) DEFAULT NULL,
  `price_max` decimal(15,2) DEFAULT NULL,
  `type` enum('Villa','Apartment','Townhouse','Penthouse','Land') NOT NULL,
  `apartment_number` varchar(50) DEFAULT NULL,
  `status` enum('Available','Reserved','Sold') DEFAULT 'Available',
  `location` varchar(255) DEFAULT NULL,
  `bedrooms` int(11) DEFAULT NULL,
  `bathrooms` int(11) DEFAULT NULL,
  `area_sqft` int(11) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `image_url2` varchar(255) DEFAULT NULL,
  `image_url3` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `title`, `description`, `developer`, `project_name`, `price_min`, `price_max`, `type`, `apartment_number`, `status`, `location`, `bedrooms`, `bathrooms`, `area_sqft`, `image_url`, `image_url2`, `image_url3`, `created_at`, `updated_at`) VALUES
(12, 'sdasd', 'sdasdasd', 'dsadsa', 'asdasdas', 5000.00, 8000.00, 'Penthouse', NULL, 'Sold', 'asdasdas', 2, 3, 22, '../uploads/properties/prop1_1777550852.jpg', '', '', '2026-04-30 17:07:32', '2026-04-30 17:16:11'),
(13, 'pehli', 'kjsajsas', 'pehla', 'pehla', 2000.00, 5000.00, 'Townhouse', '', 'Available', 'pehlaaaa', 1, 2, 80, '../uploads/properties/prop1_1777551649.jpg', '', '', '2026-04-30 17:20:41', '2026-04-30 17:20:49');

-- --------------------------------------------------------

--
-- Table structure for table `property_leads`
--

CREATE TABLE `property_leads` (
  `property_id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `property_leads`
--

INSERT INTO `property_leads` (`property_id`, `lead_id`) VALUES
(12, 15),
(13, 16);

-- --------------------------------------------------------

--
-- Table structure for table `salary_payments`
--

CREATE TABLE `salary_payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `month` varchar(2) DEFAULT NULL,
  `year` varchar(4) DEFAULT NULL,
  `fixed_amount` decimal(15,2) DEFAULT NULL,
  `commission_amount` decimal(15,2) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Paid',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'smtp_host', 'smtp.gmail.com', '2026-04-24 11:12:37', '2026-04-24 11:12:37'),
(2, 'smtp_port', '587', '2026-04-24 11:12:37', '2026-04-24 11:12:37'),
(3, 'smtp_user', 'abdul.sulanza@gmail.com', '2026-04-24 11:12:37', '2026-04-24 12:08:44'),
(4, 'smtp_pass', 'cbwxfhlwcwopoqrf', '2026-04-24 11:12:37', '2026-04-24 12:08:44'),
(5, 'smtp_from_name', 'CRM Realstate', '2026-04-24 11:12:37', '2026-04-24 11:12:37'),
(6, 'brand_name', 'CRM Realstate', '2026-04-24 11:15:22', '2026-04-24 11:15:22'),
(7, 'logo_path', 'assets/brand/logo_1777029530.png', '2026-04-24 11:15:22', '2026-04-24 11:18:50'),
(8, 'favicon_path', 'assets/brand/favicon_1777029530.png', '2026-04-24 11:15:22', '2026-04-24 11:18:50'),
(14, 'site_address', 'Sulanza Enterprises FZC LLC', '2026-04-25 10:30:01', '2026-04-25 10:43:26'),
(15, 'site_email', 'systems@sulanza.com', '2026-04-25 10:30:01', '2026-04-25 10:30:01'),
(16, 'site_phone', '+971 50 690 8324', '2026-04-25 10:30:01', '2026-04-25 10:30:01'),
(17, 'hero_title', 'Elevate Your Real Estate Business', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(18, 'hero_subtitle', 'The all-in-one CRM platform designed specifically for real estate professionals to manage leads, properties, and sales with ease.', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(19, 'feat1_title', 'Lead Management', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(20, 'feat1_desc', 'Track and nurture your leads from first contact to closing. Never miss an opportunity with our smart notification system.', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(21, 'feat2_title', 'Property Portfolio', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(22, 'feat2_desc', 'Manage all your listings in one place. High-quality image support and detailed property tracking for your entire inventory.', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(23, 'feat3_title', 'Advanced Analytics', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(24, 'feat3_desc', 'Get deep insights into your business performance. Real-time reports on sales, agent productivity, and lead conversion.', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(25, 'footer_credit', 'Sulanza Enterprises FZC LLC', '2026-04-25 10:37:11', '2026-04-25 10:37:11'),
(26, 'site_copyright', 'Sulanza Enterprises FZC LLC', '2026-04-25 10:43:26', '2026-04-25 10:43:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','manager','sales_agent') DEFAULT 'sales_agent',
  `employment_type` enum('Fixed Salary','Commission Only','Hybrid') DEFAULT 'Fixed Salary',
  `salary` decimal(10,2) DEFAULT NULL,
  `commission_percent` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_otp` varchar(6) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `username`, `password`, `role`, `employment_type`, `salary`, `commission_percent`, `created_at`, `reset_otp`, `otp_expiry`) VALUES
(1, 'admin@crm.com', 'admin', '$2y$10$fLqFFd9zFw9hxy2Orbwoc.oFTn2IXQjvq7CfulQknmx4AfJIgUAPa', 'admin', 'Fixed Salary', NULL, NULL, '2026-04-23 08:57:29', NULL, NULL),
(2, 'agent1@crm.com', 'agent1', '$2y$10$efghv1V6mBMUWtB4PtlQXuyk9CHImmtV1FxqXTg5EhY.GHMDFuFq2', 'sales_agent', 'Hybrid', 2500.00, 5.00, '2026-04-23 09:29:38', NULL, NULL),
(3, 'agent2@crm.com', 'agent2', '$2y$10$OxqGQKYYrFDGL2qRwaNTNODTy6RGT0xQRyYZCMWZ4tCJFt9Iuj6J6', 'sales_agent', 'Commission Only', NULL, 10.00, '2026-04-23 12:26:30', NULL, NULL),
(4, 'abamir042@gmail.com', 'agent3', '$2y$10$07rdf4Nwai.C9zkVxTqLNeGulsPDfjNrWIEc9nSHnYzQjUhya2DG6', 'sales_agent', 'Fixed Salary', 5000.00, NULL, '2026-04-23 14:54:08', NULL, NULL),
(5, 'manager@gmail.com', 'manager@crm.com', '$2y$10$0arssjKY.YB4atsB3S01D.OIDEXtvFw2v7zjPlKFKD1QxuoEe5946', 'manager', 'Fixed Salary', 7000.00, NULL, '2026-04-24 10:17:51', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attendance_id` (`attendance_id`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_to` (`assigned_to`);

--
-- Indexes for table `lead_history`
--
ALTER TABLE `lead_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lead_id` (`lead_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `property_leads`
--
ALTER TABLE `property_leads`
  ADD PRIMARY KEY (`property_id`,`lead_id`),
  ADD KEY `lead_id` (`lead_id`);

--
-- Indexes for table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `lead_history`
--
ALTER TABLE `lead_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `salary_payments`
--
ALTER TABLE `salary_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `attendance_logs_ibfk_1` FOREIGN KEY (`attendance_id`) REFERENCES `attendance` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leads`
--
ALTER TABLE `leads`
  ADD CONSTRAINT `leads_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `lead_history`
--
ALTER TABLE `lead_history`
  ADD CONSTRAINT `lead_history_ibfk_1` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lead_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `property_leads`
--
ALTER TABLE `property_leads`
  ADD CONSTRAINT `property_leads_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `property_leads_ibfk_2` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD CONSTRAINT `salary_payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
