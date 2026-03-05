-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 06, 2026 at 12:06 PM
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
-- Database: `bench_ojt_journey`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `theme` varchar(50) DEFAULT 'light',
  `language` varchar(10) DEFAULT 'en',
  `timezone` varchar(50) DEFAULT 'Asia/Manila',
  `is_super_admin` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `profile_picture`, `phone`, `bio`, `theme`, `language`, `timezone`, `is_super_admin`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(2, 'Bench Lipang', 'benchadmin@gmail.com', '$2y$10$sKdo3fb30FmqTPXJnREqB.yUUTrHESAFXpTSwd4tLxUbYt5iHAg.K', NULL, '0938348', 'jksdjfdj', 'light', 'en', 'Asia/Manila', 1, 1, '2026-02-06 08:38:01', '2026-01-30 06:10:54', '2026-02-06 08:38:01'),
(4, 'benjamien lipang', 'ben@gmail.com', '$2y$10$lpCLy4UeFqX.xRknHmJn9uunZlGTQoOr4YtmQhybGbaVs6ZAQ1rNK', NULL, '09356790848', 'bfndjdjdgjg', 'dark', 'es', 'Asia/Manila', 1, 1, NULL, '2026-02-02 00:51:19', '2026-02-02 00:51:19'),
(9, 'benjoy d. lipanag', 'lipangbenjoy41@gmail.com', '$2y$10$1q5aaEGjqJYWO2xDjNib2uDaRSzy3KSdp1lICfIkNi/vE9mNF.F.W', NULL, '08935858984954', '', 'light', 'en', 'Asia/Manila', 0, 1, '2026-02-05 06:39:13', '2026-02-05 06:16:21', '2026-02-05 06:39:13'),
(14, 'admin', 'admin123@obx.com', '$2y$10$jLiBt0yp4bYKGf20fjRHF.RzB4ty1Sp35Lno8lTxXqGA0/nAzc4nq', NULL, '0935678329823', 'hellow this is admin that able to track users progress', 'light', 'en', 'Asia/Manila', 0, 1, '2026-02-06 06:24:55', '2026-02-06 06:24:39', '2026-02-06 06:24:55');

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_log`
--

CREATE TABLE `admin_activity_log` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_activity_log`
--

INSERT INTO `admin_activity_log` (`id`, `admin_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:32:00'),
(2, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:38:28'),
(3, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:40:39'),
(4, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:48:11'),
(5, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:51:30'),
(6, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:51:35'),
(7, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:53:56'),
(8, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 07:54:00'),
(9, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 08:04:11'),
(10, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-30 08:06:47'),
(11, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 08:41:22'),
(12, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 08:41:36'),
(13, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 08:41:56'),
(14, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 08:42:14'),
(15, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:20:24'),
(16, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:28:23'),
(17, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:39:44'),
(18, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:41:18'),
(19, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:45:05'),
(20, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:51:07'),
(21, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 10:52:54'),
(22, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:24:59'),
(23, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:32:37'),
(24, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:32:43'),
(25, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:33:51'),
(26, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:33:58'),
(27, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:34:53'),
(28, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 11:34:58'),
(29, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 19:46:19'),
(30, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 19:53:22'),
(31, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:18:08'),
(32, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:23:42'),
(33, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:38:03'),
(34, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:38:15'),
(35, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:38:39'),
(36, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:38:49'),
(37, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:49:47'),
(38, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-30 20:49:54'),
(39, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 00:08:14'),
(40, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 00:11:26'),
(41, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 00:21:03'),
(42, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 00:21:43'),
(43, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 00:26:55'),
(44, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 00:35:21'),
(45, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 00:36:14'),
(46, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 00:36:21'),
(47, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 01:09:54'),
(48, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 01:10:00'),
(49, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 01:12:58'),
(50, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 01:15:24'),
(51, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 02:44:13'),
(52, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 02:44:20'),
(53, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 03:09:26'),
(54, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 03:12:22'),
(55, 2, 'login', 'Admin logged in successfully', '192.168.1.10', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-01-31 03:35:05'),
(56, 2, 'logout', 'Admin logged out', '192.168.1.10', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-01-31 03:35:46'),
(57, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 03:37:40'),
(58, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 05:02:20'),
(59, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 05:08:01'),
(60, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 05:09:47'),
(61, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 05:19:41'),
(62, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 06:59:16'),
(63, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 07:14:36'),
(64, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 08:03:29'),
(65, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 09:57:52'),
(66, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 10:04:18'),
(67, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 10:21:10'),
(68, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 10:29:34'),
(69, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-01-31 11:05:00'),
(70, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 12:28:14'),
(71, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 12:51:33'),
(72, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-31 13:13:23'),
(73, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 01:35:19'),
(74, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 01:42:35'),
(75, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 01:51:36'),
(76, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 02:05:42'),
(77, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 02:05:55'),
(78, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 02:31:52'),
(79, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 02:32:05'),
(80, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 03:08:33'),
(81, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 03:30:08'),
(82, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 03:32:40'),
(83, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 03:51:27'),
(84, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 03:59:41'),
(85, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 04:49:56'),
(86, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 05:29:00'),
(87, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 06:45:24'),
(88, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 07:23:28'),
(89, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 07:34:14'),
(90, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-01 07:51:26'),
(91, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-01 08:02:55'),
(92, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-02 00:25:43'),
(93, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-02 00:44:46'),
(94, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-02 00:46:39'),
(95, 2, 'create_admin', 'Created new admin account: lola lolo (lolo@gmail.com)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-02 00:58:26'),
(96, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-02 00:35:29'),
(97, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-02 01:48:20'),
(98, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-02 02:11:20'),
(99, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-02 02:11:46'),
(100, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-02 02:30:33'),
(101, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-02 02:35:45'),
(102, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-02 03:01:26'),
(103, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 01:26:55'),
(104, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 01:32:20'),
(105, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 01:47:50'),
(106, 2, 'create_admin', 'Created new admin account: jay lipang (lipang@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 02:01:30'),
(107, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 02:16:13'),
(108, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 02:25:19'),
(109, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 02:51:18'),
(110, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 02:56:03'),
(111, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:03:38'),
(112, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:19:45'),
(113, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:37:55'),
(114, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:38:29'),
(115, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:38:49'),
(116, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:47:30'),
(117, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:47:42'),
(118, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 03:53:57'),
(119, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 04:58:12'),
(120, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 05:24:39'),
(121, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 05:36:18'),
(122, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 06:19:59'),
(123, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 06:25:17'),
(124, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 06:35:15'),
(125, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 07:13:42'),
(126, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 07:13:58'),
(127, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 08:39:14'),
(128, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 08:40:37'),
(129, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 08:44:35'),
(130, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 10:47:34'),
(131, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 11:08:18'),
(132, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 11:09:22'),
(133, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 11:10:56'),
(134, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 11:11:11'),
(135, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 11:40:09'),
(136, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 11:40:19'),
(137, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:08:16'),
(138, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:08:24'),
(139, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:20:42'),
(140, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:26:08'),
(141, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:26:33'),
(142, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:27:26'),
(143, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:27:55'),
(144, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:29:08'),
(145, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:29:43'),
(146, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:31:33'),
(147, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 12:32:17'),
(148, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-03 12:41:34'),
(149, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-03 12:59:05'),
(150, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-03 13:01:21'),
(151, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 13:28:00'),
(152, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 13:52:28'),
(153, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 13:52:47'),
(154, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-03 13:53:02'),
(155, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-03 17:25:03'),
(156, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 00:44:30'),
(157, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 01:31:34'),
(158, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 01:33:34'),
(159, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 01:34:00'),
(160, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 01:34:21'),
(161, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 02:38:48'),
(162, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 02:39:00'),
(163, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 04:24:34'),
(164, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 04:45:51'),
(165, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 04:47:46'),
(166, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 04:48:43'),
(167, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 05:00:46'),
(168, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 05:12:34'),
(169, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 05:13:56'),
(170, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 05:18:31'),
(171, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 05:19:37'),
(172, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-04 05:22:08'),
(173, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 05:37:24'),
(174, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 06:24:01'),
(175, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 06:52:52'),
(176, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 06:53:13'),
(177, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 06:55:57'),
(178, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 06:56:04'),
(179, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 06:57:55'),
(180, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 07:06:47'),
(181, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 07:06:57'),
(182, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 07:07:10'),
(183, 2, 'create_admin', 'Created new admin account: bugak (bugwak@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 07:08:02'),
(184, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 07:12:30'),
(185, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 07:45:32'),
(186, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 11:33:16'),
(187, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 11:33:40'),
(188, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 20:01:16'),
(189, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 20:05:14'),
(190, 2, 'login', 'Admin logged in successfully', '192.168.1.10', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-04 20:05:35'),
(191, 2, 'logout', 'Admin logged out', '192.168.1.10', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-04 20:06:54'),
(192, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 20:07:07'),
(193, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 20:07:22'),
(194, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 20:20:53'),
(195, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 22:52:43'),
(196, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-04 23:36:31'),
(197, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:14:23'),
(198, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:27:05'),
(199, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:35:21'),
(200, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:35:30'),
(201, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:35:47'),
(202, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:38:48'),
(203, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:40:40'),
(204, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 03:40:46'),
(205, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 04:17:52'),
(206, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 04:20:10'),
(207, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 04:28:08'),
(208, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 04:30:06'),
(209, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1', '2026-02-05 04:39:39'),
(210, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 04:42:12'),
(211, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 04:42:27'),
(212, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 04:55:46'),
(213, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 04:58:10'),
(214, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 04:59:53'),
(215, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 05:03:31'),
(216, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:13:05'),
(217, 2, 'profile_update', 'Admin updated profile information', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:15:04'),
(218, 2, 'profile_update', 'Admin updated profile information', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:15:39'),
(219, 2, 'create_admin', 'Created new admin account: benjoy d. lipanag (lipangbenjoy41@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:16:21'),
(220, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:20:20'),
(221, 9, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:21:23'),
(222, 9, 'create_admin', 'Created new admin account: maka uplot (admin123@oinktrade.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:25:05'),
(223, 9, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:38:15'),
(224, 9, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:39:13'),
(225, 9, 'create_admin', 'Created new admin account: bentol lupanig (ben10@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:07:23'),
(226, 9, 'create_admin', 'Created new admin account: dance with me (dodo@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:14:28'),
(227, 9, 'create_admin', 'Created new admin account: msadm (silent@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:24:27'),
(228, 9, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:25:05'),
(229, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:28:19'),
(230, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:35:48'),
(231, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:37:21'),
(232, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 07:59:23'),
(233, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 11:07:12'),
(234, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 11:41:38'),
(235, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 11:42:26'),
(236, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 12:16:34'),
(237, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 12:51:02'),
(238, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 13:39:19'),
(239, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 18:40:55'),
(240, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 20:23:19'),
(241, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 21:40:54'),
(242, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-05 22:45:01'),
(243, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 01:01:22'),
(244, 2, 'profile_update', 'Admin updated profile information', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 01:29:49'),
(245, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 01:31:19'),
(246, 2, 'profile_update', 'Admin updated profile information', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 01:31:32'),
(247, 2, 'profile_update', 'Admin updated profile information', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 02:01:04'),
(248, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-06 06:06:57'),
(249, 2, 'create_admin', 'Created new admin account: admin (admin123@obx.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-06 06:24:39'),
(250, 2, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-06 06:24:47'),
(251, 14, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-06 06:24:55'),
(252, 2, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-06 08:15:10'),
(253, 2, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 08:38:01'),
(254, 2, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-06 08:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `admin_credentials`
--

CREATE TABLE `admin_credentials` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `plain_password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_credentials`
--

INSERT INTO `admin_credentials` (`id`, `admin_id`, `username`, `email`, `plain_password`, `created_at`, `updated_at`) VALUES
(2, 2, 'Bench Lipang', 'benchadmin@gmail.com', 'Bench@2026', '2026-01-30 06:10:54', '2026-01-30 06:10:54');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ojt_entry_id` int(11) DEFAULT NULL,
  `check_in` datetime NOT NULL,
  `check_out` datetime DEFAULT NULL,
  `location_lat` decimal(10,8) DEFAULT NULL,
  `location_lng` decimal(11,8) DEFAULT NULL,
  `accuracy` decimal(5,2) DEFAULT NULL,
  `status` enum('present','absent','late','excused') DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `check_in_date` date GENERATED ALWAYS AS (cast(`check_in` as date)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `data_exports`
--

CREATE TABLE `data_exports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `export_type` varchar(50) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `diary_entries`
--

CREATE TABLE `diary_entries` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `entry_date` date NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `hours_worked` decimal(4,2) DEFAULT 0.00,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL COMMENT 'Set when the recipient is an admin',
  `type` enum('task_assigned','task_updated','task_completed','system','reminder') DEFAULT 'system',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `metadata` text DEFAULT NULL COMMENT 'JSON data for additional info',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `admin_id`, `type`, `title`, `message`, `is_read`, `metadata`, `created_at`, `read_at`) VALUES
(41, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'ben10\'', 0, '{\"task_id\":24,\"task_title\":\"ben10\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 12:42:07', NULL),
(43, NULL, 2, 'task_updated', 'Task Rejected', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has rejected the task: \'haha\' - Reason: fgfg', 0, '{\"task_id\":25,\"task_title\":\"haha\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"reject\",\"note\":\"fgfg\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 12:50:29', NULL),
(45, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'hakdog\'', 0, '{\"task_id\":26,\"task_title\":\"hakdog\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 12:56:52', NULL),
(47, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'handle form\'', 0, '{\"task_id\":27,\"task_title\":\"handle form\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 17:25:47', NULL),
(49, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'eccomerce\'', 0, '{\"task_id\":28,\"task_title\":\"eccomerce\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 17:33:53', NULL),
(51, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'eccomerce\'', 0, '{\"task_id\":29,\"task_title\":\"eccomerce\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-03 17:41:46', NULL),
(53, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'eccoemerce\'', 0, '{\"task_id\":30,\"task_title\":\"eccoemerce\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 18:10:05', NULL),
(55, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'eccormece management system\'', 0, '{\"task_id\":31,\"task_title\":\"eccormece management system\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-04\",\"priority\":\"medium\"}', '2026-02-03 18:13:25', NULL),
(57, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'ecoomcerce\'', 0, '{\"task_id\":32,\"task_title\":\"ecoomcerce\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-03 18:14:50', NULL),
(59, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'eccmorce\'', 0, '{\"task_id\":33,\"task_title\":\"eccmorce\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-03 18:27:17', NULL),
(61, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'eatry management syste,\'', 0, '{\"task_id\":34,\"task_title\":\"eatry management syste,\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"urgent\"}', '2026-02-04 01:32:03', NULL),
(63, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'antes eastry food syste,\'', 0, '{\"task_id\":35,\"task_title\":\"antes eastry food syste,\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"urgent\"}', '2026-02-04 01:56:07', NULL),
(66, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'bech\'', 0, '{\"task_id\":36,\"task_title\":\"bech\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-04 05:13:08', NULL),
(67, NULL, 2, 'task_updated', 'Task Accepted', 'Student joyben lipang (joybench@gmail.com) has accepted the task: \'bech\'', 0, '{\"task_id\":37,\"task_title\":\"bech\",\"student_id\":33,\"student_name\":\"joyben lipang\",\"student_email\":\"joybench@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-04 05:14:28', NULL),
(71, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'gahi kaayo\'', 0, '{\"task_id\":38,\"task_title\":\"gahi kaayo\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-04 11:29:11', NULL),
(73, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'ben\'', 0, '{\"task_id\":41,\"task_title\":\"ben\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"medium\"}', '2026-02-04 11:34:06', NULL),
(76, NULL, 2, 'task_updated', 'Task Accepted', 'Student Hindsme by me (gagika@gmail.com) has accepted the task: \'lol\'', 0, '{\"task_id\":43,\"task_title\":\"lol\",\"student_id\":35,\"student_name\":\"Hindsme by me\",\"student_email\":\"gagika@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"urgent\"}', '2026-02-04 20:02:06', NULL),
(78, NULL, 2, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy1914@gmail.com) has accepted the task: \'lol\'', 0, '{\"task_id\":42,\"task_title\":\"lol\",\"student_id\":32,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy1914@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-05\",\"priority\":\"urgent\"}', '2026-02-05 04:18:45', NULL),
(79, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'hakdog\'. Priority: Medium', 0, '{\"task_id\":45,\"task_title\":\"hakdog\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 04:57:07', NULL),
(81, NULL, 2, 'task_updated', 'Task Accepted', 'Student jhon cena doe (jhonjanny@gmail.com) has accepted the task: \'hakdog\'', 0, '{\"task_id\":46,\"task_title\":\"hakdog\",\"student_id\":37,\"student_name\":\"jhon cena doe\",\"student_email\":\"jhonjanny@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 04:59:24', NULL),
(82, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'eccomerce system\'. Priority: Medium', 0, '{\"task_id\":47,\"task_title\":\"eccomerce system\",\"due_date\":\"2026-07-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:14:03', NULL),
(84, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bonjing\'. Priority: Medium', 0, '{\"task_id\":49,\"task_title\":\"bonjing\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:20:06', NULL),
(86, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'makakigwa\'. Priority: Medium', 0, '{\"task_id\":51,\"task_title\":\"makakigwa\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. lipanag\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:22:20', NULL),
(89, 41, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'hullga\'. Priority: Medium', 1, '{\"task_id\":54,\"task_title\":\"hullga\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 07:29:01', '2026-02-05 07:36:26'),
(90, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'hullga\'. Priority: Medium', 0, '{\"task_id\":55,\"task_title\":\"hullga\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 07:29:01', NULL),
(91, 40, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'hullga\'. Priority: Medium', 0, '{\"task_id\":56,\"task_title\":\"hullga\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 07:29:01', NULL),
(92, NULL, 2, 'task_updated', 'Task Accepted', 'Student ahak ahak hak (aurora@gmail.com) has accepted the task: \'hullga\'', 0, '{\"task_id\":54,\"task_title\":\"hullga\",\"student_id\":41,\"student_name\":\"ahak ahak hak\",\"student_email\":\"aurora@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\"}', '2026-02-05 07:36:26', NULL),
(93, 41, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'night system\'. Priority: Urgent', 0, '{\"task_id\":57,\"task_title\":\"night system\",\"due_date\":\"2026-03-06\",\"priority\":\"urgent\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 11:43:24', NULL),
(94, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'night system\'. Priority: Urgent', 0, '{\"task_id\":58,\"task_title\":\"night system\",\"due_date\":\"2026-03-06\",\"priority\":\"urgent\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 11:43:24', NULL),
(96, NULL, 2, 'task_updated', 'Task Accepted', 'Student dodo nsn oad (dodo@gmail.com) has accepted the task: \'night system\'', 0, '{\"task_id\":59,\"task_title\":\"night system\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-03-06\",\"priority\":\"urgent\"}', '2026-02-05 11:43:32', NULL),
(97, 41, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bentong eatery system\'. Priority: Medium', 0, '{\"task_id\":60,\"task_title\":\"bentong eatery system\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 12:07:58', NULL),
(98, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bentong eatery system\'. Priority: Medium', 0, '{\"task_id\":61,\"task_title\":\"bentong eatery system\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 12:07:58', NULL),
(100, 40, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bentong eatery system\'. Priority: Medium', 0, '{\"task_id\":63,\"task_title\":\"bentong eatery system\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 12:07:58', NULL),
(101, NULL, 2, 'task_updated', 'Task Accepted', 'Student dodo nsn oad (dodo@gmail.com) has accepted the task: \'bentong eatery system\'', 0, '{\"task_id\":62,\"task_title\":\"bentong eatery system\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\"}', '2026-02-05 12:08:24', NULL),
(103, NULL, 2, 'task_updated', 'Task Accepted', 'Student dodo nsn oad (dodo@gmail.com) has accepted the task: \'eccomerce\'', 0, '{\"task_id\":64,\"task_title\":\"eccomerce\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 18:43:41', NULL),
(105, NULL, 2, 'task_updated', 'Task Accepted', 'Student dodo nsn oad (dodo@gmail.com) has accepted the task: \'jsk\'', 0, '{\"task_id\":65,\"task_title\":\"jsk\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 18:53:57', NULL),
(108, NULL, 2, 'task_updated', 'Task Accepted', 'Student dodo nsn oad (dodo@gmail.com) has accepted the task: \'eco system\'', 0, '{\"task_id\":67,\"task_title\":\"eco system\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 19:05:40', NULL),
(110, NULL, 2, 'task_updated', 'Task Rejected', 'Student botikol okol (ognolokph@gmail.com) has rejected the task: \'dd\' - Reason: jasasu', 0, '{\"task_id\":68,\"task_title\":\"dd\",\"student_id\":44,\"student_name\":\"botikol okol\",\"student_email\":\"ognolokph@gmail.com\",\"action\":\"reject\",\"note\":\"jasasu\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 19:56:13', NULL),
(111, 44, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'hakdog\'. Priority: Medium', 1, '{\"task_id\":69,\"task_title\":\"hakdog\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 19:58:28', '2026-02-05 19:58:36'),
(112, NULL, 2, 'task_updated', 'Task Accepted', 'Student botikol okol (ognolokph@gmail.com) has accepted the task: \'hakdog\'', 0, '{\"task_id\":69,\"task_title\":\"hakdog\",\"student_id\":44,\"student_name\":\"botikol okol\",\"student_email\":\"ognolokph@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 19:58:36', NULL),
(113, 44, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'oxk\'. Priority: Medium', 1, '{\"task_id\":70,\"task_title\":\"oxk\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 20:13:19', '2026-02-05 20:13:25'),
(114, NULL, 2, 'task_updated', 'Task Accepted', 'Student botikol okol (ognolokph@gmail.com) has accepted the task: \'oxk\'', 0, '{\"task_id\":70,\"task_title\":\"oxk\",\"student_id\":44,\"student_name\":\"botikol okol\",\"student_email\":\"ognolokph@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 20:13:25', NULL),
(115, 44, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'butikok ka hahha\'. Priority: Medium', 0, '{\"task_id\":71,\"task_title\":\"butikok ka hahha\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 20:20:56', NULL),
(116, 45, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'butikok ka hahha\'. Priority: Medium', 1, '{\"task_id\":72,\"task_title\":\"butikok ka hahha\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 20:20:56', '2026-02-05 20:21:04'),
(117, NULL, 2, 'task_updated', 'Task Accepted', 'Student kok ko k o (bugwak@gmail.com) has accepted the task: \'butikok ka hahha\'', 0, '{\"task_id\":72,\"task_title\":\"butikok ka hahha\",\"student_id\":45,\"student_name\":\"kok ko k o\",\"student_email\":\"bugwak@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 20:21:04', NULL),
(118, 42, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'ixj\'. Priority: Medium', 1, '{\"task_id\":73,\"task_title\":\"ixj\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 21:44:00', '2026-02-05 21:44:10'),
(119, NULL, 2, 'task_updated', 'Task Rejected', 'Student dodo nsn oad (dodo@gmail.com) has rejected the task: \'ixj\' - Reason: kikdjds', 0, '{\"task_id\":73,\"task_title\":\"ixj\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"reject\",\"note\":\"kikdjds\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 21:44:10', NULL),
(120, 42, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'ml\'. Priority: Medium', 1, '{\"task_id\":74,\"task_title\":\"ml\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 01:02:28', '2026-02-06 08:12:01'),
(121, 41, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 0, '{\"task_id\":75,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', NULL),
(122, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 0, '{\"task_id\":76,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', NULL),
(123, 43, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 0, '{\"task_id\":77,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', NULL),
(124, 44, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 0, '{\"task_id\":78,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', NULL),
(125, 42, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 1, '{\"task_id\":79,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', '2026-02-06 08:12:11'),
(126, 40, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 0, '{\"task_id\":80,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', NULL),
(127, 45, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bennj\'. Priority: Medium', 0, '{\"task_id\":81,\"task_title\":\"bennj\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\"}', '2026-02-06 06:08:10', NULL),
(128, 41, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'banana split\'. Priority: High This is a group project with 4 members.', 0, '{\"task_id\":82,\"task_title\":\"banana split\",\"due_date\":\"2026-02-20\",\"priority\":\"high\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":11,\"group_name\":\"banana split\",\"is_group_project\":true}', '2026-02-06 06:44:27', NULL),
(129, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'banana split\'. Priority: High This is a group project with 4 members.', 0, '{\"task_id\":83,\"task_title\":\"banana split\",\"due_date\":\"2026-02-20\",\"priority\":\"high\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":11,\"group_name\":\"banana split\",\"is_group_project\":true}', '2026-02-06 06:44:27', NULL),
(130, 43, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'banana split\'. Priority: High This is a group project with 4 members.', 0, '{\"task_id\":84,\"task_title\":\"banana split\",\"due_date\":\"2026-02-20\",\"priority\":\"high\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":11,\"group_name\":\"banana split\",\"is_group_project\":true}', '2026-02-06 06:44:27', NULL),
(131, 44, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'banana split\'. Priority: High This is a group project with 4 members.', 0, '{\"task_id\":85,\"task_title\":\"banana split\",\"due_date\":\"2026-02-20\",\"priority\":\"high\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":11,\"group_name\":\"banana split\",\"is_group_project\":true}', '2026-02-06 06:44:27', NULL),
(132, 41, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'jasa\'. Priority: Medium This is a group project with 3 members.', 0, '{\"task_id\":86,\"task_title\":\"jasa\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":12,\"group_name\":\"jasa\",\"is_group_project\":true}', '2026-02-06 06:58:41', NULL),
(133, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'jasa\'. Priority: Medium This is a group project with 3 members.', 0, '{\"task_id\":87,\"task_title\":\"jasa\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":12,\"group_name\":\"jasa\",\"is_group_project\":true}', '2026-02-06 06:58:41', NULL),
(134, 43, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'jasa\'. Priority: Medium This is a group project with 3 members.', 0, '{\"task_id\":88,\"task_title\":\"jasa\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\",\"assigned_by\":\"admin\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-08\",\"group_id\":12,\"group_name\":\"jasa\",\"is_group_project\":true}', '2026-02-06 06:58:41', NULL),
(135, NULL, 2, 'task_updated', 'Task Rejected', 'Student dodo nsn oad (dodo@gmail.com) has rejected the task: \'ml\' - Reason: jxjcjxc', 0, '{\"task_id\":74,\"task_title\":\"ml\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"reject\",\"note\":\"jxjcjxc\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\"}', '2026-02-06 08:12:01', NULL),
(136, NULL, 2, 'task_updated', 'Task Rejected', 'Student dodo nsn oad (dodo@gmail.com) has rejected the task: \'bennj\' - Reason: jzxnzxn', 0, '{\"task_id\":79,\"task_title\":\"bennj\",\"student_id\":42,\"student_name\":\"dodo nsn oad\",\"student_email\":\"dodo@gmail.com\",\"action\":\"reject\",\"note\":\"jzxnzxn\",\"due_date\":\"2026-02-07\",\"priority\":\"medium\"}', '2026-02-06 08:12:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ojt_entries`
--

CREATE TABLE `ojt_entries` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `task_id` int(11) DEFAULT NULL COMMENT 'Optional link to assigned task',
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `entry_date` date NOT NULL,
  `status` enum('pending','in_progress','completed') DEFAULT 'pending',
  `hours_spent` int(11) DEFAULT 4,
  `supervisor` varchar(255) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `image_path` varchar(500) DEFAULT NULL,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON array of image filenames' CHECK (json_valid(`image_paths`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ojt_entries`
--

INSERT INTO `ojt_entries` (`id`, `user_id`, `task_id`, `title`, `description`, `entry_date`, `status`, `hours_spent`, `supervisor`, `skills`, `image_path`, `image_paths`, `created_at`, `updated_at`) VALUES
(111, 41, NULL, 'hullga form', 'jsdjsda jdad', '2026-02-12', 'completed', 12, 'sxj', 'kx', '6984489e2ce12_1770277022.png', '[\"6984489e2ce12_1770277022.png\",\"6984489e2e49f_1770277022.png\",\"6984489e2f675_1770277022.png\"]', '2026-02-05 07:37:02', '2026-02-05 07:37:02'),
(112, 42, NULL, '++night log in form', 'hadhs', '2026-03-06', 'completed', 4, 'php laravel', 'sir jules', '69848285a1f23_1770291845.png', '[\"69848285a1f23_1770291845.png\",\"69848285a3df5_1770291845.png\",\"69848285a482d_1770291845.png\"]', '2026-02-05 11:44:05', '2026-02-05 11:44:05'),
(113, 42, NULL, 'bentong eatery system', 'jasjas', '2026-02-12', 'completed', 4, 'lsxl', 'asj', NULL, NULL, '2026-02-05 12:10:01', '2026-02-05 12:10:01'),
(114, 42, NULL, 'jsk', 'ksksd', '2026-02-06', 'completed', 4, 'ksc', 'jxs', NULL, NULL, '2026-02-05 18:55:11', '2026-02-05 18:55:21'),
(115, 42, NULL, 'jskksdk', 'ksksdkxck', '2026-02-06', 'completed', 4, 'sdksd', 'kxck', NULL, NULL, '2026-02-05 18:55:45', '2026-02-05 18:55:45'),
(116, 42, NULL, 'eccomerce', 'zxhh', '2026-02-06', 'completed', 4, 'kxsdck', 'ksdk', NULL, NULL, '2026-02-05 18:56:01', '2026-02-05 18:56:01'),
(117, 42, NULL, 'form login  an dashboard', 'kkls', '2026-02-06', 'completed', 4, 'kxk', 'laravel pph', '6984ea3005f76_1770318384.png', '[\"6984ea3005f76_1770318384.png\",\"6984ea3008046_1770318384.png\",\"6984ea300916f_1770318384.png\"]', '2026-02-05 19:06:24', '2026-02-05 19:06:24'),
(118, 42, NULL, 'logo un functionality', 'kksh', '2026-02-06', 'completed', 12, 'jsj', 'jsj', '6984ea4e5989a_1770318414.png', '[\"6984ea4e5989a_1770318414.png\",\"6984ea4e59c0e_1770318414.png\",\"6984ea4e5a00c_1770318414.png\"]', '2026-02-05 19:06:54', '2026-02-05 19:06:54'),
(119, 44, 69, 'form hackdog', 'jaj', '2026-02-06', 'completed', 12, 'jxsj', 'ksxk', '6984f6938c5f4_1770321555.png', '[\"6984f6938c5f4_1770321555.png\",\"6984f6938dbf0_1770321555.png\",\"6984f6938ed38_1770321555.png\"]', '2026-02-05 19:59:15', '2026-02-05 19:59:15'),
(120, 44, 70, 'oxckd s', 'ash', '2026-02-06', 'completed', 4, 'kiscolx', 'xc', '6984fa01836f7_1770322433.png', '[\"6984fa01836f7_1770322433.png\",\"6984fa0184712_1770322433.png\",\"6984fa0184ed6_1770322433.png\"]', '2026-02-05 20:13:53', '2026-02-05 20:13:53'),
(121, 45, 72, 'butikok ka hahha  - log in form', 'hzxhcxsxjs', '2026-02-06', 'completed', 12, 'kxk', 'php laravel react', '6984fbd74a3e3_1770322903.png', '[\"6984fbd74a3e3_1770322903.png\",\"6984fbd74bdaf_1770322903.png\",\"6984fbd74d5e9_1770322903.png\"]', '2026-02-05 20:21:43', '2026-02-05 20:21:43');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `user_type` enum('admin','user') NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `otp_code`, `user_type`, `expires_at`, `is_used`, `created_at`) VALUES
(2, 'lipangbenjoy41@gmail.com', '798972', 'admin', '2026-02-06 19:14:44', 0, '2026-02-06 11:04:44');

-- --------------------------------------------------------

--
-- Table structure for table `saved_reports`
--

CREATE TABLE `saved_reports` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `filters` text DEFAULT NULL COMMENT 'JSON filter configuration',
  `columns` text DEFAULT NULL COMMENT 'JSON column configuration',
  `date_range` varchar(100) DEFAULT NULL,
  `format` varchar(20) DEFAULT 'pdf',
  `file_path` varchar(500) DEFAULT NULL,
  `generated_by` int(11) NOT NULL COMMENT 'admin_id',
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `download_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','in_progress','completed','cancelled') DEFAULT 'pending',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `assignee_id` int(11) DEFAULT NULL COMMENT 'user_id from users table',
  `assignee_type` enum('student','admin') DEFAULT 'student',
  `assigned_by` int(11) DEFAULT NULL COMMENT 'admin_id who assigned',
  `start_date` date DEFAULT NULL COMMENT 'Date when the task was assigned or accepted',
  `due_date` date DEFAULT NULL,
  `estimated_hours` decimal(5,2) DEFAULT 0.00,
  `actual_hours` decimal(5,2) DEFAULT 0.00,
  `progress` tinyint(3) DEFAULT 0 COMMENT '0-100 percentage',
  `tags` varchar(255) DEFAULT NULL COMMENT 'comma separated tags',
  `category_id` int(11) DEFAULT NULL COMMENT 'Category from task_categories table',
  `attachments` text DEFAULT NULL COMMENT 'JSON array of file paths',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `accepted_status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `accepted_note` text DEFAULT NULL,
  `accepted_admin_notified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `title`, `description`, `status`, `priority`, `assignee_id`, `assignee_type`, `assigned_by`, `start_date`, `due_date`, `estimated_hours`, `actual_hours`, `progress`, `tags`, `category_id`, `attachments`, `created_at`, `updated_at`, `completed_at`, `accepted_at`, `accepted_status`, `accepted_note`, `accepted_admin_notified`) VALUES
(69, 'hakdog', 'jaj', 'completed', 'medium', 44, 'student', 2, NULL, '2026-02-06', 0.00, 12.00, 100, 'kkxzkx', NULL, NULL, '2026-02-05 19:58:28', '2026-02-05 19:59:15', '2026-02-05 19:59:15', '2026-02-05 19:58:36', 'accepted', '', 0),
(70, 'oxk', 'ash', 'in_progress', 'medium', 44, 'student', 2, NULL, '2026-02-06', 0.00, 4.00, 50, 'sds', NULL, NULL, '2026-02-05 20:13:19', '2026-02-05 20:13:53', NULL, '2026-02-05 20:13:25', 'accepted', '', 0),
(71, 'butikok ka hahha', 'hzxhcx', 'pending', 'medium', 44, 'student', 2, NULL, '2026-02-06', 0.00, 0.00, 0, 'jxjjxj', NULL, NULL, '2026-02-05 20:20:56', '2026-02-05 20:20:56', NULL, NULL, 'pending', NULL, 0),
(72, 'butikok ka hahha', 'hzxhcx', 'completed', 'medium', 45, 'student', 2, NULL, '2026-02-06', 0.00, 12.00, 100, 'jxjjxj', NULL, NULL, '2026-02-05 20:20:56', '2026-02-05 20:21:43', '2026-02-05 20:21:43', '2026-02-05 20:21:04', 'accepted', '', 0),
(73, 'ixj', 'kxk', 'pending', 'medium', 42, 'student', 2, NULL, '2026-02-06', 0.00, 0.00, 0, 'kk', NULL, NULL, '2026-02-05 21:44:00', '2026-02-05 21:44:10', NULL, '2026-02-05 21:44:10', 'rejected', 'kikdjds', 0),
(74, 'ml', 'jasj', 'pending', 'medium', 42, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, '', NULL, NULL, '2026-02-06 01:02:28', '2026-02-06 08:12:01', NULL, '2026-02-06 08:12:01', 'rejected', 'jxjcjxc', 0),
(75, 'bennj', 'ksk', 'pending', 'medium', 41, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 06:08:10', NULL, NULL, 'pending', NULL, 0),
(76, 'bennj', 'ksk', 'pending', 'medium', 36, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 06:08:10', NULL, NULL, 'pending', NULL, 0),
(77, 'bennj', 'ksk', 'pending', 'medium', 43, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 06:08:10', NULL, NULL, 'pending', NULL, 0),
(78, 'bennj', 'ksk', 'pending', 'medium', 44, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 06:08:10', NULL, NULL, 'pending', NULL, 0),
(79, 'bennj', 'ksk', 'pending', 'medium', 42, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 08:12:11', NULL, '2026-02-06 08:12:11', 'rejected', 'jzxnzxn', 0),
(80, 'bennj', 'ksk', 'pending', 'medium', 40, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 06:08:10', NULL, NULL, 'pending', NULL, 0),
(81, 'bennj', 'ksk', 'pending', 'medium', 45, 'student', 2, NULL, '2026-02-07', 0.00, 0.00, 0, 'ksdj', NULL, NULL, '2026-02-06 06:08:10', '2026-02-06 06:08:10', NULL, NULL, 'pending', NULL, 0),
(82, 'banana split', 'jas', 'pending', 'high', 41, 'student', 14, NULL, '2026-02-20', 0.00, 0.00, 0, 'sds', NULL, NULL, '2026-02-06 06:44:27', '2026-02-06 06:44:27', NULL, NULL, 'pending', NULL, 0),
(83, 'banana split', 'jas', 'pending', 'high', 36, 'student', 14, NULL, '2026-02-20', 0.00, 0.00, 0, 'sds', NULL, NULL, '2026-02-06 06:44:27', '2026-02-06 06:44:27', NULL, NULL, 'pending', NULL, 0),
(84, 'banana split', 'jas', 'pending', 'high', 43, 'student', 14, NULL, '2026-02-20', 0.00, 0.00, 0, 'sds', NULL, NULL, '2026-02-06 06:44:27', '2026-02-06 06:44:27', NULL, NULL, 'pending', NULL, 0),
(85, 'banana split', 'jas', 'pending', 'high', 44, 'student', 14, NULL, '2026-02-20', 0.00, 0.00, 0, 'sds', NULL, NULL, '2026-02-06 06:44:27', '2026-02-06 06:44:27', NULL, NULL, 'pending', NULL, 0),
(86, 'jasa', 'is', 'pending', 'medium', 41, 'student', 14, NULL, '2026-02-07', 0.00, 0.00, 0, 'dd', NULL, NULL, '2026-02-06 06:58:41', '2026-02-06 06:58:41', NULL, NULL, 'pending', NULL, 0),
(87, 'jasa', 'is', 'pending', 'medium', 36, 'student', 14, NULL, '2026-02-07', 0.00, 0.00, 0, 'dd', NULL, NULL, '2026-02-06 06:58:41', '2026-02-06 06:58:41', NULL, NULL, 'pending', NULL, 0),
(88, 'jasa', 'is', 'pending', 'medium', 43, 'student', 14, NULL, '2026-02-07', 0.00, 0.00, 0, 'dd', NULL, NULL, '2026-02-06 06:58:41', '2026-02-06 06:58:41', NULL, NULL, 'pending', NULL, 0);

--
-- Triggers `tasks`
--
DELIMITER $$
CREATE TRIGGER `task_status_on_insert` BEFORE INSERT ON `tasks` FOR EACH ROW BEGIN
    -- If progress is 100%, set status to completed
    IF NEW.progress = 100 THEN
        SET NEW.status = 'completed';
        -- Set completed_at timestamp if not already set
        IF NEW.completed_at IS NULL THEN
            SET NEW.completed_at = NOW();
        END IF;
    -- If task is accepted, set to in_progress
    ELSEIF NEW.accepted_status = 'accepted' AND NEW.progress > 0 THEN
        SET NEW.status = 'in_progress';
    -- If task is accepted but progress is 0, set to in_progress
    ELSEIF NEW.accepted_status = 'accepted' AND NEW.progress = 0 THEN
        SET NEW.status = 'in_progress';
    -- If task is not accepted yet, set to pending
    ELSEIF NEW.accepted_status = 'pending' OR NEW.accepted_status = 'rejected' THEN
        SET NEW.status = 'pending';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `task_status_on_update` BEFORE UPDATE ON `tasks` FOR EACH ROW BEGIN
    -- If progress reaches 100%, set status to completed
    IF NEW.progress = 100 AND OLD.progress < 100 THEN
        SET NEW.status = 'completed';
        -- Set completed_at timestamp if not already set
        IF NEW.completed_at IS NULL THEN
            SET NEW.completed_at = NOW();
        END IF;
    -- If progress goes back below 100% from completed, revert to in_progress
    ELSEIF NEW.progress < 100 AND OLD.progress = 100 THEN
        SET NEW.status = 'in_progress';
        SET NEW.completed_at = NULL;
    -- If task acceptance changes from pending to accepted
    ELSEIF NEW.accepted_status = 'accepted' AND OLD.accepted_status = 'pending' THEN
        -- Only set to in_progress if not already completed
        IF NEW.progress < 100 THEN
            SET NEW.status = 'in_progress';
        END IF;
    -- If task is rejected, set to pending
    ELSEIF NEW.accepted_status = 'rejected' THEN
        SET NEW.status = 'pending';
    -- If accepted_status goes back to pending
    ELSEIF NEW.accepted_status = 'pending' AND OLD.accepted_status = 'accepted' THEN
        -- Only set to pending if not completed
        IF NEW.progress < 100 THEN
            SET NEW.status = 'pending';
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `task_activity_log`
--

CREATE TABLE `task_activity_log` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_activity_log`
--

INSERT INTO `task_activity_log` (`id`, `task_id`, `admin_id`, `user_id`, `action`, `description`, `old_value`, `new_value`, `created_at`) VALUES
(97, 69, 2, NULL, 'created', 'Task \'hakdog\' created and assigned to student', NULL, NULL, '2026-02-05 19:58:28'),
(98, 69, NULL, 44, 'accept', 'Task accepted by student', NULL, NULL, '2026-02-05 19:58:36'),
(99, 70, 2, NULL, 'created', 'Task \'oxk\' created and assigned to student', NULL, NULL, '2026-02-05 20:13:19'),
(100, 70, NULL, 44, 'accept', 'Task accepted by student', NULL, NULL, '2026-02-05 20:13:25'),
(101, 71, 2, NULL, 'created', 'Task \'butikok ka hahha\' created and assigned to student', NULL, NULL, '2026-02-05 20:20:56'),
(102, 72, 2, NULL, 'created', 'Task \'butikok ka hahha\' created and assigned to student', NULL, NULL, '2026-02-05 20:20:56'),
(103, 72, NULL, 45, 'accept', 'Task accepted by student', NULL, NULL, '2026-02-05 20:21:04'),
(104, 73, 2, NULL, 'created', 'Task \'ixj\' created and assigned to student', NULL, NULL, '2026-02-05 21:44:00'),
(105, 73, NULL, 42, 'reject', 'Task rejected by student - Note: kikdjds', NULL, NULL, '2026-02-05 21:44:10'),
(106, 74, 2, NULL, 'created', 'Task \'ml\' created and assigned to student', NULL, NULL, '2026-02-06 01:02:28'),
(107, 75, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(108, 76, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(109, 77, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(110, 78, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(111, 79, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(112, 80, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(113, 81, 2, NULL, 'created', 'Task \'bennj\' created and assigned to student', NULL, NULL, '2026-02-06 06:08:10'),
(114, 82, 14, NULL, 'created', 'Task \'banana split\' created and assigned to student (Group: banana split)', NULL, NULL, '2026-02-06 06:44:27'),
(115, 83, 14, NULL, 'created', 'Task \'banana split\' created and assigned to student (Group: banana split)', NULL, NULL, '2026-02-06 06:44:27'),
(116, 84, 14, NULL, 'created', 'Task \'banana split\' created and assigned to student (Group: banana split)', NULL, NULL, '2026-02-06 06:44:27'),
(117, 85, 14, NULL, 'created', 'Task \'banana split\' created and assigned to student (Group: banana split)', NULL, NULL, '2026-02-06 06:44:27'),
(118, 86, 14, NULL, 'created', 'Task \'jasa\' created and assigned to student (Group: jasa)', NULL, NULL, '2026-02-06 06:58:41'),
(119, 87, 14, NULL, 'created', 'Task \'jasa\' created and assigned to student (Group: jasa)', NULL, NULL, '2026-02-06 06:58:41'),
(120, 88, 14, NULL, 'created', 'Task \'jasa\' created and assigned to student (Group: jasa)', NULL, NULL, '2026-02-06 06:58:41'),
(121, 74, NULL, 42, 'reject', 'Task rejected by student - Note: jxjcjxc', NULL, NULL, '2026-02-06 08:12:01'),
(122, 79, NULL, 42, 'reject', 'Task rejected by student - Note: jzxnzxn', NULL, NULL, '2026-02-06 08:12:11');

-- --------------------------------------------------------

--
-- Table structure for table `task_categories`
--

CREATE TABLE `task_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#6366f1' COMMENT 'Hex color code',
  `icon` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL COMMENT 'admin_id who created',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_categories`
--

INSERT INTO `task_categories` (`id`, `name`, `description`, `color`, `icon`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Development', 'Web and software development tasks', '#6366f1', 'fa-code', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(2, 'Design', 'UI/UX and graphic design tasks', '#10b981', 'fa-paint-brush', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(3, 'Testing', 'Quality assurance and testing tasks', '#f59e0b', 'fa-bug', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(4, 'Documentation', 'Technical and user documentation', '#8b5cf6', 'fa-book', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(5, 'Research', 'Research and analysis tasks', '#06b6d4', 'fa-search', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(6, 'Meeting', 'Meetings and discussions', '#ec4899', 'fa-users', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(7, 'Support', 'Customer support and assistance', '#14b8a6', 'fa-headset', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26'),
(8, 'Other', 'Miscellaneous tasks', '#6b7280', 'fa-ellipsis-h', 1, NULL, '2026-02-02 02:16:26', '2026-02-02 02:16:26');

-- --------------------------------------------------------

--
-- Table structure for table `task_comments`
--

CREATE TABLE `task_comments` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('admin','student') DEFAULT 'admin',
  `comment` text NOT NULL,
  `attachments` text DEFAULT NULL COMMENT 'JSON array of file paths',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin') DEFAULT 'student',
  `company` varchar(255) DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `supervisor` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `theme` varchar(50) DEFAULT 'light',
  `language` varchar(10) DEFAULT 'en',
  `timezone` varchar(50) DEFAULT 'Asia/Manila',
  `ojt_hours` int(11) DEFAULT 480
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `company`, `position`, `supervisor`, `start_date`, `end_date`, `created_at`, `updated_at`, `phone`, `department`, `student_id`, `bio`, `profile_picture`, `theme`, `language`, `timezone`, `ojt_hours`) VALUES
(36, 'ben joy D. lipang', 'lipang1914@gmail.com', '$2y$10$Q58YaGwkXWmtFCLthzX1h.BrC82c0.BZWLJoRzB4R6CWhPkwlx1Fm', 'student', NULL, NULL, NULL, NULL, NULL, '2026-02-05 04:28:59', '2026-02-05 04:28:59', NULL, NULL, NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 600),
(40, 'js js js', 'ben10@gmail.com', '$2y$10$k.u11fMOI3Ux9gOsz1uZcuyloO.w5gQ55Db5CDFll8EWovDWew7q2', 'student', NULL, NULL, NULL, NULL, NULL, '2026-02-05 07:25:46', '2026-02-05 07:25:46', NULL, NULL, NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 123),
(41, 'ahak ahak hak', 'aurora@gmail.com', '$2y$10$/6NFnD4vD8rcbkTEh8dw.uqoWx51mzXcVYVqGyMY2cfY0AWneN7SG', 'student', 'obx sofware technology', 'developer', 'bfjnfd', '2022-12-12', '2022-12-12', '2026-02-05 07:26:18', '2026-02-05 07:28:00', '09347347478', 'ics camiguin polytehcnic state college', '129439', 'jsxjcjc', 'uploads/profile_pictures/profile_41_1770276433.png', 'light', 'en', 'Asia/Manila', 213),
(42, 'dodo nsn oad', 'dodo@gmail.com', '$2y$10$0eU7Nv03lCm3GFjBC3hKh.2Y3Sx8mvI4f.7GuBet11h3q6MABzf6q', 'student', 'obx software solutions', 'wev develoepr', 'sir jules', '2026-02-04', '2026-05-12', '2026-02-05 11:42:10', '2026-02-06 08:12:50', 'kxkcx', 'ustp', '193389', 'jsjsd', 'uploads/profile_pictures/profile_42_1770327732.png', 'light', 'en', 'Asia/Manila', 120),
(43, 'bonjing adsjing chinjoming', 'ine@gmail.com', '$2y$10$9Aq4ELrUgQh1Ir44mvpKZeuwtjxPay89fUg6opcNuTMJG2ZlQtduq', 'student', 'obx software solutions', 'wev developer', 'sir joles', '2027-01-25', '2026-05-06', '2026-02-05 19:33:16', '2026-02-05 19:34:52', '09356790848', 'iecs-cpsc', '22-0692', 'im hacker', NULL, 'light', 'en', 'Asia/Manila', 120),
(44, 'botikol okol', 'ognolokph@gmail.com', '$2y$10$QKTQ2QYxu4hIj6Vj/RUyo..eP.LsGGVu6TT8o9U1t4Wkoxgc/bX6K', 'student', 'obx software solutions', 'web developer', 'sir jules', '2026-02-06', '2026-04-08', '2026-02-05 19:43:21', '2026-02-05 20:14:50', '09555647254', 'iecs - cpsc', '22-0692', 'im future innovator', 'uploads/profile_pictures/profile_44_1770321310.png', 'light', 'en', 'Asia/Manila', 120),
(45, 'kok ko k o', 'bugwak@gmail.com', '$2y$10$J7oqoHTGN.os8Kzip3iTXewpZWxl.cbx6fUYaeFlag0/HJktQap1K', 'student', 'obx software solutions', 'web developer', 'sir jules', '2026-12-12', '2023-12-12', '2026-02-05 20:18:41', '2026-02-05 22:37:00', '093747547', 'iecs - cpspc', '1239338', 'im under npa team', NULL, 'light', 'en', 'Asia/Manila', 420);

-- --------------------------------------------------------

--
-- Table structure for table `user_credentials`
--

CREATE TABLE `user_credentials` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `plain_password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Stores plain text credentials for administrative access only. Main authentication uses hashed passwords in users table.';

--
-- Dumping data for table `user_credentials`
--

INSERT INTO `user_credentials` (`id`, `user_id`, `username`, `email`, `plain_password`, `created_at`, `updated_at`) VALUES
(17, 36, 'ben joy D. lipang', 'lipang1914@gmail.com', 'benjoy1914', '2026-02-05 04:28:59', '2026-02-05 04:28:59'),
(21, 40, 'js js js', 'ben10@gmail.com', 'ben10A11', '2026-02-05 07:25:46', '2026-02-05 07:25:46'),
(22, 41, 'ahak ahak hak', 'aurora@gmail.com', 'aurora123', '2026-02-05 07:26:18', '2026-02-05 07:26:18'),
(23, 42, 'dodo nsn oad', 'dodo@gmail.com', 'dodong123', '2026-02-05 11:42:10', '2026-02-05 11:42:10'),
(24, 43, 'bonjing adsjing chinjoming', 'ine@gmail.com', 'sjdjsj23722', '2026-02-05 19:33:16', '2026-02-05 19:33:16'),
(25, 44, 'botikol okol', 'ognolokph@gmail.com', 'ognolok123', '2026-02-05 19:43:21', '2026-02-05 19:43:21'),
(26, 45, 'kok ko k o', 'bugwak@gmail.com', 'bugwak123', '2026-02-05 20:18:41', '2026-02-05 20:18:41');

-- --------------------------------------------------------

--
-- Table structure for table `user_groups`
--

CREATE TABLE `user_groups` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color` varchar(7) DEFAULT '#6366f1',
  `icon` varchar(50) DEFAULT 'users',
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_groups`
--

INSERT INTO `user_groups` (`id`, `name`, `description`, `color`, `icon`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(11, 'banana split', 'jas', '#9f9eb6', 'shield', 1, 14, '2026-02-06 06:44:27', '2026-02-06 06:44:27'),
(12, 'jasa', 'is', '#6366f1', 'users', 1, 14, '2026-02-06 06:58:41', '2026-02-06 06:58:41');

-- --------------------------------------------------------

--
-- Table structure for table `user_group_members`
--

CREATE TABLE `user_group_members` (
  `id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `added_by` int(11) DEFAULT NULL COMMENT 'admin_id',
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_group_members`
--

INSERT INTO `user_group_members` (`id`, `group_id`, `user_id`, `added_by`, `added_at`) VALUES
(13, 11, 41, 14, '2026-02-06 06:44:27'),
(14, 11, 36, 14, '2026-02-06 06:44:27'),
(15, 11, 43, 14, '2026-02-06 06:44:27'),
(16, 11, 44, 14, '2026-02-06 06:44:27'),
(17, 12, 41, 14, '2026-02-06 06:58:41'),
(18, 12, 36, 14, '2026-02-06 06:58:41'),
(19, 12, 43, 14, '2026-02-06 06:58:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `admin_credentials`
--
ALTER TABLE `admin_credentials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_admin` (`admin_id`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ojt_entry_id` (`ojt_entry_id`),
  ADD KEY `idx_attendance_user_checkin` (`user_id`,`check_in`),
  ADD KEY `idx_attendance_user_date` (`user_id`,`check_in_date`),
  ADD KEY `idx_attendance_date` (`check_in_date`);

--
-- Indexes for table `data_exports`
--
ALTER TABLE `data_exports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `diary_entries`
--
ALTER TABLE `diary_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_admin_id` (`admin_id`);

--
-- Indexes for table `ojt_entries`
--
ALTER TABLE `ojt_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_entry_date` (`entry_date`),
  ADD KEY `idx_task_id` (`task_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `saved_reports`
--
ALTER TABLE `saved_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_generated_by` (`generated_by`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_priority` (`priority`),
  ADD KEY `idx_due_date` (`due_date`),
  ADD KEY `idx_assignee` (`assignee_id`),
  ADD KEY `idx_assigned_by` (`assigned_by`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `fk_task_category` (`category_id`);

--
-- Indexes for table `task_activity_log`
--
ALTER TABLE `task_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task` (`task_id`),
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `task_categories`
--
ALTER TABLE `task_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task` (`task_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_credentials`
--
ALTER TABLE `user_credentials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user` (`user_id`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `user_groups`
--
ALTER TABLE `user_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `is_active` (`is_active`);

--
-- Indexes for table `user_group_members`
--
ALTER TABLE `user_group_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_group_user` (`group_id`,`user_id`),
  ADD KEY `group_id` (`group_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `added_by` (`added_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=255;

--
-- AUTO_INCREMENT for table `admin_credentials`
--
ALTER TABLE `admin_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `data_exports`
--
ALTER TABLE `data_exports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `diary_entries`
--
ALTER TABLE `diary_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=137;

--
-- AUTO_INCREMENT for table `ojt_entries`
--
ALTER TABLE `ojt_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `saved_reports`
--
ALTER TABLE `saved_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `task_activity_log`
--
ALTER TABLE `task_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=123;

--
-- AUTO_INCREMENT for table `task_categories`
--
ALTER TABLE `task_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `task_comments`
--
ALTER TABLE `task_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `user_credentials`
--
ALTER TABLE `user_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `user_groups`
--
ALTER TABLE `user_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user_group_members`
--
ALTER TABLE `user_group_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  ADD CONSTRAINT `fk_admin_activity` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admin_credentials`
--
ALTER TABLE `admin_credentials`
  ADD CONSTRAINT `fk_admin_credentials` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`ojt_entry_id`) REFERENCES `ojt_entries` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `data_exports`
--
ALTER TABLE `data_exports`
  ADD CONSTRAINT `data_exports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `diary_entries`
--
ALTER TABLE `diary_entries`
  ADD CONSTRAINT `diary_entries_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ojt_entries`
--
ALTER TABLE `ojt_entries`
  ADD CONSTRAINT `ojt_entries_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ojt_entries_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `saved_reports`
--
ALTER TABLE `saved_reports`
  ADD CONSTRAINT `fk_report_admin` FOREIGN KEY (`generated_by`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_task_category` FOREIGN KEY (`category_id`) REFERENCES `task_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_activity_log`
--
ALTER TABLE `task_activity_log`
  ADD CONSTRAINT `task_activity_log_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `task_activity_log_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_categories`
--
ALTER TABLE `task_categories`
  ADD CONSTRAINT `fk_category_created_by` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `task_comments`
--
ALTER TABLE `task_comments`
  ADD CONSTRAINT `task_comments_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_credentials`
--
ALTER TABLE `user_credentials`
  ADD CONSTRAINT `fk_user_credentials_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_groups`
--
ALTER TABLE `user_groups`
  ADD CONSTRAINT `fk_group_created_by` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_group_members`
--
ALTER TABLE `user_group_members`
  ADD CONSTRAINT `fk_group_members_admin` FOREIGN KEY (`added_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_group_members_group` FOREIGN KEY (`group_id`) REFERENCES `user_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_group_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
