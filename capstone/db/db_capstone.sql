-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 16, 2026 at 01:29 AM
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
-- Database: `db_capstone`
--

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int(11) NOT NULL,
  `branch_name` varchar(255) NOT NULL,
  `branch_code` varchar(50) NOT NULL,
  `address` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `branch_name`, `branch_code`, `address`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Main Branch', 'MAIN-001', '123 Main St, Manila', 'active', '2026-01-10 16:25:47', '2026-01-10 16:25:47'),
(2, 'Makati Branch', 'MKT-001', '456 Ayala Ave, Makati', 'active', '2026-01-10 16:25:47', '2026-01-10 16:25:47'),
(3, 'Muntinlupa Branch', 'QC-001', '789 Commonwealth Ave, QC', 'active', '2026-01-10 16:25:47', '2026-01-13 21:45:42');

-- --------------------------------------------------------

--
-- Table structure for table `branch_product`
--

CREATE TABLE `branch_product` (
  `id` int(11) NOT NULL,
  `id_prod` int(11) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `product_name` varchar(10) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_category` varchar(20) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `lp_active` tinyint(1) DEFAULT NULL,
  `expiration` date DEFAULT NULL,
  `lp_action` enum('none','discount_50','b1t1','clearance','sold','waste') DEFAULT NULL,
  `lp_tier` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branch_product`
--

INSERT INTO `branch_product` (`id`, `id_prod`, `branch_id`, `product_name`, `quantity`, `last_updated`, `id_category`, `price`, `lp_active`, `expiration`, `lp_action`, `lp_tier`) VALUES
(21, 46, 3, 'Kape', 5, '2026-01-17 12:43:18', '14', 25.00, NULL, '2026-09-17', NULL, NULL),
(22, 47, 3, 'Ketchup', 2, '2026-01-18 07:41:51', '18', 85.00, NULL, '2026-03-17', NULL, NULL),
(24, 50, 3, 'Milk', 5, '2026-01-17 12:43:18', '14', 10.00, NULL, '2026-03-17', NULL, NULL),
(27, 46, 2, 'Kape', 5, '2026-01-17 12:46:42', '14', 25.00, NULL, '2026-09-17', NULL, NULL),
(29, 48, 2, 'Soy Sauce', 5, '2026-01-17 12:46:42', '18', 125.00, NULL, '2026-03-17', NULL, NULL),
(30, 50, 2, 'Milk', 3, '2026-01-17 12:46:42', '14', 10.00, NULL, '2026-03-17', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `id_prod` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `id_category` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `lp_tier` varchar(20) DEFAULT NULL,
  `sale_tag` varchar(50) DEFAULT NULL,
  `lp_active` tinyint(1) DEFAULT NULL,
  `expiration` date DEFAULT NULL,
  `pstatus` varchar(50) DEFAULT NULL,
  `lp_action` enum('none','discount_50','b1t1','clearance','sold','waste') DEFAULT 'none'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`id_prod`, `name`, `id_category`, `price`, `quantity`, `created_at`, `updated_at`, `lp_tier`, `sale_tag`, `lp_active`, `expiration`, `pstatus`, `lp_action`) VALUES
(46, 'Kape', 14, 25.00, 90, '2026-01-17 12:27:19', NULL, NULL, NULL, 0, '2026-09-17', NULL, 'none'),
(47, 'Ketchup', 18, 85.00, 497, '2026-01-17 12:28:02', NULL, NULL, NULL, 0, '2026-03-17', NULL, 'none'),
(48, 'Soy Sauce', 18, 125.00, 245, '2026-01-17 12:28:36', NULL, NULL, NULL, 0, '2026-03-17', NULL, 'none'),
(50, 'Milk', 14, 10.00, 42, '2026-01-17 12:29:55', NULL, NULL, NULL, 0, '2026-03-17', NULL, 'none'),
(52, 'Kimchi Side Dish', 8, 120.00, 20, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-22', NULL, 'none'),
(53, 'Spicy Cucumber Salad', 8, 95.00, 18, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-24', NULL, 'none'),
(54, 'Pickled Radish', 8, 90.00, 25, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-27', NULL, 'none'),
(55, 'Korean Fish Cake', 8, 130.00, 15, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-29', NULL, 'none'),
(56, 'Seasoned Spinach', 8, 85.00, 20, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-30', NULL, 'none'),
(57, 'Soy Bean Sprouts', 8, 80.00, 22, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-02', NULL, 'none'),
(58, 'Sweet Potato Salad', 8, 110.00, 18, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-04', NULL, 'none'),
(59, 'Garlic Anchovies', 8, 140.00, 16, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-06', NULL, 'none'),
(60, 'Banana Milk Drink', 14, 70.00, 50, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-21', NULL, 'none'),
(61, 'Strawberry Milk Drink', 14, 72.00, 45, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-25', NULL, 'none'),
(62, 'Melon Milk Drink', 14, 72.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-28', NULL, 'none'),
(63, 'Peach Juice Drink', 14, 68.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-30', NULL, 'none'),
(64, 'Grape Juice Drink', 14, 68.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-03', NULL, 'none'),
(65, 'Apple Juice Drink', 14, 68.00, 28, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-05', NULL, 'none'),
(66, 'Samyang Spicy Ramen', 15, 85.00, 60, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-20', NULL, 'none'),
(67, 'Shin Ramyun Noodles', 15, 95.00, 55, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-23', NULL, 'none'),
(68, 'Kimchi Cup Noodles', 15, 75.00, 65, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-26', NULL, 'none'),
(69, 'Hot Chicken Ramen', 15, 98.00, 50, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-28', NULL, 'none'),
(70, 'Soy Sauce Ramen', 15, 80.00, 70, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-30', NULL, 'none'),
(71, 'Seafood Ramyun Bowl', 15, 92.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-01', NULL, 'none'),
(72, 'Frozen Mandu Dumplings', 16, 180.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-24', NULL, 'none'),
(73, 'Frozen Bulgogi Beef', 16, 220.00, 20, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-29', NULL, 'none'),
(74, 'Frozen Tteokbokki Pack', 16, 170.00, 25, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-02', NULL, 'none'),
(75, 'Frozen Korean Corn Dog', 16, 95.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-06', NULL, 'none'),
(76, 'Frozen Fish Cake Pack', 16, 140.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-09', NULL, 'none'),
(77, 'Korean Yogurt Beverage', 18, 55.00, 90, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-22', NULL, 'none'),
(78, 'Peach Soda Beverage', 18, 60.00, 80, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-26', NULL, 'none'),
(79, 'Melon Soda Beverage', 18, 60.00, 75, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-29', NULL, 'none'),
(80, 'Apple Soda Beverage', 18, 60.00, 70, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-02', NULL, 'none'),
(81, 'Grape Soda Beverage', 18, 60.00, 65, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-04-05', NULL, 'none'),
(82, 'Gochujang Chili Paste', 19, 150.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-24', NULL, 'none'),
(83, 'Doenjang Soybean Paste', 19, 140.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-27', NULL, 'none'),
(84, 'Korean Soy Sauce', 19, 120.00, 45, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-03-30', NULL, 'none'),
(85, 'Kimchi Premium Pack', 8, 150.00, 20, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-15', NULL, 'none'),
(86, 'Spicy Radish Kimchi', 8, 135.00, 22, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-01', NULL, 'none'),
(87, 'Seasoned Seaweed', 8, 95.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-06-20', NULL, 'none'),
(88, 'Braised Potatoes', 8, 100.00, 25, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-10', NULL, 'none'),
(89, 'Korean Egg Roll Side', 8, 120.00, 18, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-06-28', NULL, 'none'),
(90, 'Korean Coffee Drink', 14, 85.00, 45, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-20', NULL, 'none'),
(91, 'Vanilla Latte Drink', 14, 88.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-25', NULL, 'none'),
(92, 'Mocha Coffee Drink', 14, 90.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-01', NULL, 'none'),
(93, 'Cold Brew Coffee', 14, 95.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-10', NULL, 'none'),
(94, 'Sweet Rice Punch Drink', 14, 75.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-06-18', NULL, 'none'),
(95, 'Korean Barley Tea', 14, 65.00, 50, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-01', NULL, 'none'),
(96, 'Beef Flavor Ramen', 15, 88.00, 60, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-05', NULL, 'none'),
(97, 'Cheese Ramyun', 15, 90.00, 55, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-10', NULL, 'none'),
(98, 'Spicy Seafood Ramyun', 15, 92.00, 50, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-15', NULL, 'none'),
(99, 'Kimchi Ramyun Bowl', 15, 89.00, 45, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-20', NULL, 'none'),
(100, 'Chicken Ramyun Cup', 15, 87.00, 60, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-01', NULL, 'none'),
(101, 'Bulgogi Ramyun Pack', 15, 95.00, 50, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-15', NULL, 'none'),
(102, 'Spicy Squid Ramyun', 15, 99.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-01', NULL, 'none'),
(103, 'Black Bean Jajang Noodles', 15, 105.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-10', NULL, 'none'),
(104, 'Frozen Chicken Mandu', 16, 185.00, 25, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-22', NULL, 'none'),
(105, 'Frozen Kimchi Dumplings', 16, 180.00, 28, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-30', NULL, 'none'),
(106, 'Frozen Bulgogi Rice Bowl', 16, 210.00, 20, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-05', NULL, 'none'),
(107, 'Frozen Kimchi Fried Rice', 16, 190.00, 25, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-10', NULL, 'none'),
(108, 'Frozen Seafood Pancake', 16, 170.00, 20, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-18', NULL, 'none'),
(109, 'Frozen Pork Mandu', 16, 185.00, 22, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-05', NULL, 'none'),
(110, 'Korean Cola Beverage', 18, 60.00, 70, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-10', NULL, 'none'),
(111, 'Peach Sparkling Drink', 18, 62.00, 65, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-18', NULL, 'none'),
(112, 'Melon Sparkling Drink', 18, 62.00, 65, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-22', NULL, 'none'),
(113, 'Apple Sparkling Drink', 18, 62.00, 60, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-07-25', NULL, 'none'),
(114, 'Grape Sparkling Drink', 18, 62.00, 60, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-01', NULL, 'none'),
(115, 'Korean Lemon Soda', 18, 64.00, 55, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-08-10', NULL, 'none'),
(116, 'Sesame Oil Bottle', 19, 170.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-15', NULL, 'none'),
(117, 'Spicy Chili Oil', 19, 165.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-20', NULL, 'none'),
(118, 'Sweet Soy Sauce', 19, 150.00, 40, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-09-25', NULL, 'none'),
(119, 'Garlic Soy Marinade', 19, 155.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-10-01', NULL, 'none'),
(120, 'Bulgogi Marinade Sauce', 19, 165.00, 30, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-10-10', NULL, 'none'),
(121, 'Korean BBQ Sauce', 19, 160.00, 35, '2026-03-16 00:22:44', NULL, NULL, NULL, NULL, '2026-10-15', NULL, 'none');

-- --------------------------------------------------------

--
-- Table structure for table `product_batches`
--

CREATE TABLE `product_batches` (
  `id_batch` int(11) NOT NULL,
  `id_prod` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `expiration_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_status_history`
--

CREATE TABLE `request_status_history` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request_status_history`
--

INSERT INTO `request_status_history` (`id`, `request_id`, `old_status`, `new_status`, `changed_by`, `notes`, `created_at`) VALUES
(25, 40, NULL, 'pending', NULL, 'Request created', '2026-01-13 23:59:57'),
(26, 41, NULL, 'pending', NULL, 'Request created', '2026-01-17 06:56:13'),
(27, 42, NULL, 'pending', NULL, 'Request created', '2026-01-17 12:39:35'),
(28, 43, NULL, 'pending', NULL, 'Request created', '2026-01-17 12:40:59'),
(29, 44, NULL, 'pending', NULL, 'Request created', '2026-01-17 15:08:54');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `sale_id` varchar(50) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','gcash','credit_card','debit_card') DEFAULT 'cash',
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `sale_id`, `branch_id`, `customer_name`, `total_amount`, `payment_method`, `sale_date`, `created_by`) VALUES
(1, 'SALE-2026-000001', 3, 'beta', 20.00, 'cash', '2026-01-17 11:13:51', NULL),
(2, 'SALE-2026-000002', 3, 'testing', 308.00, 'cash', '2026-01-17 12:44:15', NULL),
(3, 'SALE-2026-000003', 3, 'scene', 255.00, 'gcash', '2026-01-18 07:41:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `product_name`, `quantity`, `unit_price`) VALUES
(4, 1, 44, 'Ramen', 1, 20.00),
(5, 2, 45, 'Hotdog', 2, 85.00),
(6, 2, 49, 'Longadog', 2, 69.00),
(7, 3, 45, 'Hotdog', 2, 85.00),
(8, 3, 47, 'Ketchup', 1, 85.00);

-- --------------------------------------------------------

--
-- Table structure for table `stock_requests`
--

CREATE TABLE `stock_requests` (
  `id` int(11) NOT NULL,
  `request_id` varchar(50) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `status` enum('pending','approved','rejected','completed','shipped') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `total_cost` decimal(10,2) DEFAULT 0.00,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_reason` text DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_requests`
--

INSERT INTO `stock_requests` (`id`, `request_id`, `branch_id`, `title`, `priority`, `status`, `notes`, `total_cost`, `approved_by`, `approved_at`, `rejected_reason`, `completed_at`, `created_at`, `updated_at`) VALUES
(40, 'REQ-2026-000001', 2, 'test', 'medium', 'completed', 'sample', 525.00, 0, '2026-01-13 17:00:47', NULL, '2026-01-14 00:02:12', '2026-01-13 23:59:57', '2026-01-14 00:02:12'),
(41, 'REQ-2026-000002', 3, 'branch2', 'low', 'completed', 'rtegerg', 100.00, 0, '2026-01-16 23:56:45', NULL, '2026-01-17 06:57:51', '2026-01-17 06:56:13', '2026-01-17 06:57:51'),
(42, 'REQ-2026-000003', 3, 'test', 'medium', 'completed', 'qwert', 1625.00, 0, '2026-01-17 05:42:42', NULL, '2026-01-17 12:43:18', '2026-01-17 12:39:35', '2026-01-17 12:43:18'),
(43, 'REQ-2026-000004', 2, 'beta', 'low', 'completed', 'qwerty', 1481.00, 0, '2026-01-17 05:42:41', NULL, '2026-01-17 12:46:42', '2026-01-17 12:40:58', '2026-01-17 12:46:42'),
(44, 'REQ-2026-000005', 3, 'qwe', 'low', 'pending', 'wefewf', 24.00, NULL, NULL, NULL, NULL, '2026-01-17 15:08:54', '2026-01-17 15:08:54');

-- --------------------------------------------------------

--
-- Table structure for table `stock_request_items`
--

CREATE TABLE `stock_request_items` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_request_items`
--

INSERT INTO `stock_request_items` (`id`, `request_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `created_at`) VALUES
(27, 40, 44, 'Ramen', 5, 20.00, '2026-01-13 23:59:57'),
(28, 40, 42, 'kimchi', 5, 85.00, '2026-01-13 23:59:57'),
(29, 41, 44, 'Ramen', 5, 20.00, '2026-01-17 06:56:13'),
(30, 42, 45, 'Hotdog', 5, 85.00, '2026-01-17 12:39:35'),
(31, 42, 46, 'Kape', 5, 25.00, '2026-01-17 12:39:35'),
(32, 42, 47, 'Ketchup', 3, 85.00, '2026-01-17 12:39:35'),
(33, 42, 49, 'Longadog', 5, 69.00, '2026-01-17 12:39:35'),
(34, 42, 50, 'Milk', 5, 10.00, '2026-01-17 12:39:35'),
(35, 42, 42, 'kimchi', 5, 85.00, '2026-01-17 12:39:35'),
(36, 43, 45, 'Hotdog', 5, 85.00, '2026-01-17 12:40:58'),
(37, 43, 46, 'Kape', 5, 25.00, '2026-01-17 12:40:59'),
(38, 43, 49, 'Longadog', 4, 69.00, '2026-01-17 12:40:59'),
(39, 43, 48, 'Soy Sauce', 5, 125.00, '2026-01-17 12:40:59'),
(40, 43, 50, 'Milk', 3, 10.00, '2026-01-17 12:40:59'),
(41, 44, 51, 'Ice cream', 2, 12.00, '2026-01-17 15:08:54');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_category`
--

CREATE TABLE `tbl_category` (
  `id_category` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_category`
--

INSERT INTO `tbl_category` (`id_category`, `name`, `description`, `created_at`) VALUES
(8, 'Side Dishes (Banchan)', 'Quick and Easy Side Dishes', '2025-09-30 06:25:59'),
(14, 'Drinks', 'refreshing drinks', '2026-01-13 15:07:26'),
(15, 'Noodles', 'lucky me', '2026-01-13 15:07:41'),
(16, 'Cold', 'sample test', '2026-01-13 23:44:55'),
(18, 'Condiments', 'sample  test', '2026-01-13 23:53:06'),
(19, 'Frozen', '', '2026-01-17 12:26:34');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_users`
--

CREATE TABLE `tbl_users` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `username` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `position` enum('admin','user') DEFAULT 'user',
  `branch_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_users`
--

INSERT INTO `tbl_users` (`id`, `firstname`, `lastname`, `username`, `password`, `position`, `branch_id`, `created_at`) VALUES
(13, 'Justine', 'Oli', 'admin', '123', 'admin', 1, '2026-01-13 21:39:33'),
(14, 'Ange', 'Rodri', 'makati', '123', 'user', 2, '2026-01-13 21:44:26'),
(15, 'Jhercy', 'Co', 'Muntinlupa', '123', 'user', 3, '2026-01-13 21:46:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_code` (`branch_code`);

--
-- Indexes for table `branch_product`
--
ALTER TABLE `branch_product`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_prod` (`id_prod`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`id_prod`),
  ADD KEY `id_category` (`id_category`);

--
-- Indexes for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD PRIMARY KEY (`id_batch`),
  ADD KEY `id_prod` (`id_prod`);

--
-- Indexes for table `request_status_history`
--
ALTER TABLE `request_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_request` (`request_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_id` (`sale_id`),
  ADD KEY `idx_branch` (`branch_id`),
  ADD KEY `idx_sale_date` (`sale_date`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sale` (`sale_id`);

--
-- Indexes for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_branch` (`branch_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `stock_request_items`
--
ALTER TABLE `stock_request_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_request` (`request_id`);

--
-- Indexes for table `tbl_category`
--
ALTER TABLE `tbl_category`
  ADD PRIMARY KEY (`id_category`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `tbl_users`
--
ALTER TABLE `tbl_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `branch_id` (`branch_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `branch_product`
--
ALTER TABLE `branch_product`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `id_prod` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT for table `product_batches`
--
ALTER TABLE `product_batches`
  MODIFY `id_batch` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_status_history`
--
ALTER TABLE `request_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `stock_requests`
--
ALTER TABLE `stock_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `stock_request_items`
--
ALTER TABLE `stock_request_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `tbl_category`
--
ALTER TABLE `tbl_category`
  MODIFY `id_category` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `tbl_users`
--
ALTER TABLE `tbl_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `branch_product`
--
ALTER TABLE `branch_product`
  ADD CONSTRAINT `branch_product_ibfk_1` FOREIGN KEY (`id_prod`) REFERENCES `product` (`id_prod`) ON DELETE CASCADE;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`id_category`) REFERENCES `tbl_category` (`id_category`) ON DELETE CASCADE;

--
-- Constraints for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD CONSTRAINT `product_batches_ibfk_1` FOREIGN KEY (`id_prod`) REFERENCES `product` (`id_prod`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `request_status_history`
--
ALTER TABLE `request_status_history`
  ADD CONSTRAINT `request_status_history_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `stock_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD CONSTRAINT `stock_requests_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_request_items`
--
ALTER TABLE `stock_request_items`
  ADD CONSTRAINT `stock_request_items_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `stock_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tbl_users`
--
ALTER TABLE `tbl_users`
  ADD CONSTRAINT `tbl_users_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
