-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 22, 2026 at 02:41 PM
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
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` varchar(50) NOT NULL,
  `balance` decimal(15,2) DEFAULT 0.00,
  `displaySubcategory` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `name`, `code`, `type`, `balance`, `displaySubcategory`, `created_at`, `updated_at`) VALUES
(0, 'Cash', '1001', 'asset', 0.00, '0.00', '2026-05-20 10:29:02', '2026-05-20 10:29:02'),
(4, 'Bank', '1002', 'asset', 0.00, '40000.00', '2026-05-20 10:35:51', '2026-05-20 10:35:52'),
(5, 'amir', '1003', 'asset', 0.00, '40000.00', '2026-05-20 10:35:52', '2026-05-20 10:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `accounts_acc`
--

CREATE TABLE `accounts_acc` (
  `id` bigint(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` varchar(50) NOT NULL,
  `balance` decimal(15,2) DEFAULT 0.00,
  `displaySubcategory` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts_acc`
--

INSERT INTO `accounts_acc` (`id`, `name`, `code`, `type`, `balance`, `displaySubcategory`, `created_at`, `updated_at`) VALUES
(4, 'Bank', '1002', 'asset', 30000.00, 'Bank', '2026-05-20 10:35:51', '2026-05-21 17:09:07'),
(9, 'Property Booking Sales', '3001', 'capital', -210000.00, 'Booking Sales', '2026-05-21 16:41:31', '2026-05-22 12:25:31'),
(10, 'Cash', '1001', 'asset', 115000.00, 'Cash', '2026-05-21 16:55:48', '2026-05-22 12:25:31'),
(11, 'sariye wala', '2001', 'liability', -150000.00, 'Vendor', '2026-05-21 17:04:55', '2026-05-21 17:08:25'),
(12, 'Abdullah Amir', '2002', 'liability', -500000.00, 'Investor', '2026-05-21 17:05:03', '2026-05-21 17:07:20'),
(13, 'Asad', '1003', 'asset', 65000.00, 'Customer', '2026-05-21 17:05:18', '2026-05-21 17:09:30'),
(14, 'Sulanza Tower', '1004', 'asset', 650000.00, 'Property', '2026-05-21 17:05:42', '2026-05-21 17:08:25'),
(15, 'shayan', '1005', 'asset', 0.00, 'Customer', '2026-05-22 12:17:25', '2026-05-22 12:25:31');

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

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `flat_id` int(11) NOT NULL,
  `total_selling_price` decimal(15,2) NOT NULL,
  `down_payment_percent` decimal(5,2) NOT NULL,
  `down_payment_amount` decimal(15,2) NOT NULL,
  `remaining_balance` decimal(15,2) NOT NULL,
  `duration_months` int(11) NOT NULL,
  `monthly_installment` decimal(15,2) NOT NULL,
  `booking_date` date NOT NULL,
  `status` enum('Booked','Cancelled','Completed') DEFAULT 'Booked',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_id`, `property_id`, `flat_id`, `total_selling_price`, `down_payment_percent`, `down_payment_amount`, `remaining_balance`, `duration_months`, `monthly_installment`, `booking_date`, `status`, `created_at`, `updated_at`) VALUES
(11, 7, 10, 8, 100000.00, 30.00, 30000.00, 65000.00, 12, 5833.33, '2026-05-21', 'Booked', '2026-05-21 22:09:07', '2026-05-21 22:09:30'),
(12, 8, 10, 9, 110000.00, 100.00, 110000.00, 0.00, 0, 0.00, '2026-05-22', 'Booked', '2026-05-22 17:25:31', '2026-05-22 17:25:31');

-- --------------------------------------------------------

--
-- Table structure for table `booking_installments`
--

CREATE TABLE `booking_installments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `installment_number` int(11) NOT NULL,
  `installment_month` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_account_id` bigint(20) NOT NULL,
  `payment_account_name` varchar(255) DEFAULT NULL,
  `accounting_tx_id` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_installments`
--

INSERT INTO `booking_installments` (`id`, `booking_id`, `installment_number`, `installment_month`, `amount`, `payment_date`, `payment_account_id`, `payment_account_name`, `accounting_tx_id`, `created_at`) VALUES
(7, 11, 1, '2026-05-01', 5000.00, '2026-05-21', 10, 'Cash', 6, '2026-05-21 22:09:30');

-- --------------------------------------------------------

--
-- Table structure for table `bulk_transactions`
--

CREATE TABLE `bulk_transactions` (
  `id` bigint(20) NOT NULL,
  `batch_id` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debitAccountId` bigint(20) DEFAULT NULL,
  `creditAccountId` bigint(20) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bulk_transactions_acc`
--

CREATE TABLE `bulk_transactions_acc` (
  `id` bigint(20) NOT NULL,
  `batch_id` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debitAccountId` bigint(20) DEFAULT NULL,
  `creditAccountId` bigint(20) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `address`, `cnic`, `created_at`, `updated_at`) VALUES
(7, 'Asad', '03123456789', 'asad@gmail.com', 'sasa', '12345-7654321-1', '2026-05-21 22:05:18', '2026-05-21 22:05:18'),
(8, 'shayan', '03451203192', 'shayan@gmail.com', 'address abc', '42201-058866-1', '2026-05-22 17:17:25', '2026-05-22 17:17:25');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `investor_id` int(11) DEFAULT NULL,
  `expense_date` date NOT NULL,
  `description` text NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `accounting_tx_id` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `property_id`, `vendor_id`, `investor_id`, `expense_date`, `description`, `amount`, `category`, `category_id`, `payment_method`, `reference_number`, `created_at`, `updated_at`, `accounting_tx_id`) VALUES
(13, 10, NULL, 7, '2026-05-21', 'purchase', 500000.00, NULL, 1, NULL, '', '2026-05-21 17:07:20', '2026-05-21 17:07:20', 1),
(14, 10, 8, NULL, '2026-05-21', 'material', 100000.00, 'material', 2, NULL, '', '2026-05-21 17:08:06', '2026-05-21 17:08:06', 2),
(15, 10, 8, NULL, '2026-05-21', 'Labour cost', 50000.00, 'labours', 3, NULL, '', '2026-05-21 17:08:25', '2026-05-21 17:08:25', 3);

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `created_at`) VALUES
(1, 'purchase', '2026-05-20 11:35:49'),
(2, 'material', '2026-05-20 11:35:59'),
(3, 'labours', '2026-05-20 11:36:09'),
(4, 'renovation', '2026-05-20 11:36:17');

-- --------------------------------------------------------

--
-- Table structure for table `investors`
--

CREATE TABLE `investors` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `investors`
--

INSERT INTO `investors` (`id`, `name`, `phone`, `email`, `address`, `created_at`, `updated_at`) VALUES
(7, 'Abdullah Amir', '03451203199', 'abdul.sulanza@gmail.com', 'asasas', '2026-05-21 17:05:03', '2026-05-21 17:05:03');

-- --------------------------------------------------------

--
-- Table structure for table `kv_store`
--

CREATE TABLE `kv_store` (
  `id` int(11) NOT NULL,
  `k` varchar(100) NOT NULL,
  `v` longtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kv_store`
--

INSERT INTO `kv_store` (`id`, `k`, `v`, `updated_at`) VALUES
(1, 'appSettings', '{\"subcategories\":[\"cash\",\"bank\"]}', '2026-05-20 10:34:29'),
(3, 'accounts', '[{\"id\":10,\"name\":\"Cash\",\"code\":\"1001\",\"type\":\"asset\",\"displaySubcategory\":\"Cash\",\"balance\":0},{\"id\":4,\"name\":\"Bank\",\"code\":\"1002\",\"type\":\"asset\",\"displaySubcategory\":\"Bank\",\"balance\":0},{\"id\":13,\"name\":\"Asad\",\"code\":\"1003\",\"type\":\"asset\",\"displaySubcategory\":\"Customer\",\"balance\":0},{\"id\":11,\"name\":\"sariye wala\",\"code\":\"2001\",\"type\":\"liability\",\"displaySubcategory\":\"Vendor\",\"balance\":0},{\"id\":12,\"name\":\"Abdullah Amir\",\"code\":\"2002\",\"type\":\"liability\",\"displaySubcategory\":\"Investor\",\"balance\":0},{\"id\":9,\"name\":\"Property Booking Sales\",\"code\":\"3001\",\"type\":\"capital\",\"displaySubcategory\":\"Booking Sales\",\"balance\":0},{\"id\":14,\"name\":\"Sulanza Tower\",\"code\":\"1004\",\"type\":\"asset\",\"displaySubcategory\":\"Property\",\"balance\":0}]', '2026-05-21 17:05:42');

-- --------------------------------------------------------

--
-- Table structure for table `kv_store_acc`
--

CREATE TABLE `kv_store_acc` (
  `id` int(11) NOT NULL,
  `k` varchar(100) NOT NULL,
  `v` longtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `total_expenses` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `title`, `description`, `developer`, `project_name`, `price_min`, `price_max`, `type`, `apartment_number`, `status`, `location`, `bedrooms`, `bathrooms`, `area_sqft`, `image_url`, `image_url2`, `image_url3`, `created_at`, `updated_at`, `total_expenses`) VALUES
(10, 'Sulanza Tower', NULL, NULL, NULL, 0.00, 0.00, 'Land', NULL, 'Available', 'abc location', NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-21 22:05:42', '2026-05-21 22:05:42', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `property_investors`
--

CREATE TABLE `property_investors` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `investor_id` int(11) NOT NULL,
  `investment_amount` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Table structure for table `property_units`
--

CREATE TABLE `property_units` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `unit_number` varchar(100) NOT NULL,
  `unit_type` varchar(100) NOT NULL,
  `covered_area` int(11) DEFAULT NULL,
  `min_price` decimal(15,2) DEFAULT NULL,
  `max_price` decimal(15,2) DEFAULT NULL,
  `status` enum('Available','Sold','Reserved') DEFAULT 'Available',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `property_units`
--

INSERT INTO `property_units` (`id`, `property_id`, `unit_number`, `unit_type`, `covered_area`, `min_price`, `max_price`, `status`, `created_at`, `updated_at`) VALUES
(8, 10, 'Ground Floor', 'Studio', 400, 50000.00, 100000.00, 'Reserved', '2026-05-21 22:07:02', '2026-05-21 22:09:07'),
(9, 10, 'Floor 1', '3-Bed DD', 800, 80000.00, 120000.00, 'Sold', '2026-05-21 22:07:02', '2026-05-22 17:25:31');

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
(1, 'brand_name', 'Sulanza Realstate', '2026-05-20 15:35:28', '2026-05-20 15:35:28'),
(2, 'logo_path', 'assets/brand/logo_1779291335.png', '2026-05-20 15:35:28', '2026-05-20 15:35:35'),
(3, 'favicon_path', 'assets/brand/favicon_1779291335.png', '2026-05-20 15:35:28', '2026-05-20 15:35:35');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` bigint(20) NOT NULL,
  `date` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debitAccountId` bigint(20) DEFAULT NULL,
  `creditAccountId` bigint(20) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `date`, `description`, `debitAccountId`, `creditAccountId`, `amount`, `reference`, `created_at`, `updated_at`) VALUES
(1, '2026-05-20', 'Down Payment - A tower - Flat 104', 4, 5, 40000.00, NULL, '2026-05-20 10:35:52', '2026-05-20 10:35:52');

-- --------------------------------------------------------

--
-- Table structure for table `transactions_acc`
--

CREATE TABLE `transactions_acc` (
  `id` bigint(20) NOT NULL,
  `date` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `debitAccountId` bigint(20) DEFAULT NULL,
  `creditAccountId` bigint(20) DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions_acc`
--

INSERT INTO `transactions_acc` (`id`, `date`, `description`, `debitAccountId`, `creditAccountId`, `amount`, `reference`, `created_at`, `updated_at`) VALUES
(1, '2026-05-21', 'purchase', 14, 12, 500000.00, '', '2026-05-21 17:07:20', '2026-05-21 17:07:20'),
(2, '2026-05-21', 'material', 14, 11, 100000.00, '', '2026-05-21 17:08:06', '2026-05-21 17:08:06'),
(3, '2026-05-21', 'Labour cost', 14, 11, 50000.00, '', '2026-05-21 17:08:25', '2026-05-21 17:08:25'),
(4, '2026-05-21', 'Booking Receivable: Asad - Sulanza Tower - Flat Ground Floor - Total Price: Rs 100,000.00', 13, 9, 100000.00, NULL, '2026-05-21 17:09:07', '2026-05-21 17:09:07'),
(5, '2026-05-21', 'Down Payment: Asad - Sulanza Tower - Flat Ground Floor - Amount: Rs 30,000.00 (Paid via Bank)', 4, 13, 30000.00, NULL, '2026-05-21 17:09:07', '2026-05-21 17:09:07'),
(6, '2026-05-21', 'Installment (May 2026) - Sulanza Tower - Flat Ground Floor', 10, 13, 5000.00, 'INST-May 2026', '2026-05-21 17:09:30', '2026-05-21 17:09:30'),
(7, '2026-05-22', 'Booking Receivable: shayan - Sulanza Tower - Flat Floor 1 - Total Price: Rs 110,000.00', 15, 9, 110000.00, NULL, '2026-05-22 12:25:31', '2026-05-22 12:25:31'),
(8, '2026-05-22', 'Down Payment: shayan - Sulanza Tower - Flat Floor 1 - Amount: Rs 110,000.00 (Paid via Cash)', 10, 15, 110000.00, NULL, '2026-05-22 12:25:31', '2026-05-22 12:25:31');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `email_acc` varchar(255) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `password_acc` varchar(255) DEFAULT NULL,
  `role` enum('admin','manager','sales_agent','investor') DEFAULT 'sales_agent',
  `investor_id` int(11) DEFAULT NULL,
  `role_acc` varchar(50) DEFAULT NULL,
  `permissions_acc` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`permissions_acc`)),
  `status` varchar(20) DEFAULT 'active',
  `employment_type` enum('Fixed Salary','Commission Only','Hybrid') DEFAULT 'Fixed Salary',
  `salary` decimal(10,2) DEFAULT NULL,
  `commission_percent` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_otp` varchar(6) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `email_acc`, `username`, `password`, `password_acc`, `role`, `investor_id`, `role_acc`, `permissions_acc`, `status`, `employment_type`, `salary`, `commission_percent`, `created_at`, `reset_otp`, `otp_expiry`, `permissions`, `updated_at`) VALUES
(1, 'admin@gmail.com', NULL, 'Abdullah Amir', '$2y$10$wH6H6pIYHXciQeCHCC6A.emiWkAl.NlvFj/AEt0kQGeepXOw74AxK', NULL, 'admin', NULL, NULL, NULL, 'active', 'Fixed Salary', NULL, NULL, '2026-05-20 12:28:57', NULL, NULL, NULL, '2026-05-20 12:34:24'),
(3, 'abdul.sulanza@gmail.com', NULL, 'Abdullah Amir (Investor)', '$2y$10$7hDUuL9M0qpjy.d3IG0jx.FoOTPji6TrtnFFmzwFGrtrYZpVAWdq.', NULL, 'investor', 2, NULL, NULL, 'active', 'Fixed Salary', NULL, NULL, '2026-05-20 12:33:06', NULL, NULL, NULL, '2026-05-20 12:33:06'),
(4, 'admin@example.com', NULL, 'admin', 'admin123', NULL, 'admin', NULL, NULL, NULL, 'active', 'Fixed Salary', NULL, NULL, '2026-05-21 16:26:32', NULL, NULL, '[\"view_transactions\",\"create_transactions\",\"edit_transactions\",\"delete_transactions\",\"view_reports\",\"download_reports\",\"manage_users\"]', '2026-05-21 16:26:32');

-- --------------------------------------------------------

--
-- Table structure for table `users_acc`
--

CREATE TABLE `users_acc` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`permissions`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users_acc`
--

INSERT INTO `users_acc` (`id`, `username`, `email`, `password`, `role`, `permissions`, `created_at`, `updated_at`) VALUES
(277, 'abdullah', 'abdullah@gmail.com', 'abdullah123', 'admin', '[\"view_transactions\",\"create_transactions\",\"edit_transactions\",\"delete_transactions\",\"view_reports\",\"download_reports\",\"manage_users\"]', '2026-04-20 12:20:35', '2026-04-20 12:20:35');

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vendors`
--

INSERT INTO `vendors` (`id`, `name`, `phone`, `email`, `address`, `created_at`, `updated_at`) VALUES
(8, 'sariye wala', '03451203199', 'abc@gmail.com', 'abc', '2026-05-21 17:04:55', '2026-05-21 17:04:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `accounts_acc`
--
ALTER TABLE `accounts_acc`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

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
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `flat_id` (`flat_id`);

--
-- Indexes for table `booking_installments`
--
ALTER TABLE `booking_installments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `payment_date` (`payment_date`);

--
-- Indexes for table `bulk_transactions`
--
ALTER TABLE `bulk_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `debitAccountId` (`debitAccountId`),
  ADD KEY `creditAccountId` (`creditAccountId`),
  ADD KEY `batch_id` (`batch_id`),
  ADD KEY `date` (`date`);

--
-- Indexes for table `bulk_transactions_acc`
--
ALTER TABLE `bulk_transactions_acc`
  ADD PRIMARY KEY (`id`),
  ADD KEY `batch_id` (`batch_id`),
  ADD KEY `date` (`date`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `investors`
--
ALTER TABLE `investors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kv_store`
--
ALTER TABLE `kv_store`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `k` (`k`);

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
-- Indexes for table `property_investors`
--
ALTER TABLE `property_investors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `investor_id` (`investor_id`);

--
-- Indexes for table `property_leads`
--
ALTER TABLE `property_leads`
  ADD PRIMARY KEY (`property_id`,`lead_id`),
  ADD KEY `lead_id` (`lead_id`);

--
-- Indexes for table `property_units`
--
ALTER TABLE `property_units`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_property_id` (`property_id`);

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
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `date` (`date`),
  ADD KEY `debitAccountId` (`debitAccountId`),
  ADD KEY `creditAccountId` (`creditAccountId`);

--
-- Indexes for table `transactions_acc`
--
ALTER TABLE `transactions_acc`
  ADD PRIMARY KEY (`id`),
  ADD KEY `date` (`date`),
  ADD KEY `debitAccountId` (`debitAccountId`),
  ADD KEY `creditAccountId` (`creditAccountId`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `email_acc` (`email_acc`);

--
-- Indexes for table `users_acc`
--
ALTER TABLE `users_acc`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `booking_installments`
--
ALTER TABLE `booking_installments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `bulk_transactions`
--
ALTER TABLE `bulk_transactions`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bulk_transactions_acc`
--
ALTER TABLE `bulk_transactions_acc`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `investors`
--
ALTER TABLE `investors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `kv_store`
--
ALTER TABLE `kv_store`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lead_history`
--
ALTER TABLE `lead_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `property_investors`
--
ALTER TABLE `property_investors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `property_units`
--
ALTER TABLE `property_units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `salary_payments`
--
ALTER TABLE `salary_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `transactions_acc`
--
ALTER TABLE `transactions_acc`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users_acc`
--
ALTER TABLE `users_acc`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=278;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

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
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`flat_id`) REFERENCES `property_units` (`id`);

--
-- Constraints for table `bulk_transactions`
--
ALTER TABLE `bulk_transactions`
  ADD CONSTRAINT `bulk_transactions_ibfk_1` FOREIGN KEY (`debitAccountId`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `bulk_transactions_ibfk_2` FOREIGN KEY (`creditAccountId`) REFERENCES `accounts` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `expenses_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL;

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
-- Constraints for table `property_investors`
--
ALTER TABLE `property_investors`
  ADD CONSTRAINT `property_investors_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `property_investors_ibfk_2` FOREIGN KEY (`investor_id`) REFERENCES `investors` (`id`) ON DELETE CASCADE;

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

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`debitAccountId`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`creditAccountId`) REFERENCES `accounts` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
