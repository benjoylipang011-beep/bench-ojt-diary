-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 05, 2026 at 07:31 AM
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
(1, 'Super Admin', 'admin@ojtjourney.com', '$2y$10$mrZqQKzWsdhgvlBITO0WiuZeFmN/iqOu1kQhUOwilfoEcdHXdqE9q', NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 1, 1, NULL, '2026-01-30 06:10:54', '2026-01-30 07:25:39'),
(2, 'Bench Lipang', 'benchadmin@gmail.com', '$2y$10$sKdo3fb30FmqTPXJnREqB.yUUTrHESAFXpTSwd4tLxUbYt5iHAg.K', NULL, '0938348', 'jksdjfdj', 'light', 'en', 'Asia/Manila', 1, 1, '2026-02-05 06:13:05', '2026-01-30 06:10:54', '2026-02-05 06:15:39'),
(3, 'John Admin', 'johnadmin@gmail.com', '$2y$10$YPKDelChq.QlE6qKClPRD.Gi8w5MxBSPHl1z6BdmKUd0UXQCR/Vi2', NULL, '+63 912 345 6789', 'System Administrator', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-01-29 22:30:00', '2026-01-29 22:30:00'),
(4, 'benjamien lipang', 'ben@gmail.com', '$2y$10$lpCLy4UeFqX.xRknHmJn9uunZlGTQoOr4YtmQhybGbaVs6ZAQ1rNK', NULL, '09356790848', 'bfndjdjdgjg', 'dark', 'es', 'Asia/Manila', 1, 1, NULL, '2026-02-02 00:51:19', '2026-02-02 00:51:19'),
(5, 'jsdjk', 'benjo@gmail.com', '$2y$10$oQUyULqHlUe12Ehcgaon..6FnyDOSr9E1MdynxE4egqcLXJ3MWS32', NULL, '09356790838345', 'iasdisdfid', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-02 00:57:02', '2026-02-02 00:57:02'),
(6, 'lola lolo', 'lolo@gmail.com', '$2y$10$pZU7GTZy7z9zvUvPzSg0Lugh/O3zorLI6R7MeACI5eIepDUk9v77y', NULL, '09356790838345', 'xzjcxs sdfsdif', 'light', 'en', 'Asia/Manila', 1, 1, NULL, '2026-02-02 00:58:26', '2026-02-02 00:58:26'),
(7, 'jay lipang', 'lipang@gmail.com', '$2y$10$I.xdNvBit1dtvmdwhzu//eom0JZhFvdUwz7.FW2WOJ51yho/VuQ7y', NULL, '09356790848', 'juasdajfdj', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-03 02:01:30', '2026-02-03 02:01:30'),
(8, 'bugak', 'bugwak@gmail.com', '$2y$10$ixSIY/JxebKZmF/9FQJq9uwhIiR1n/XDMYQ1g0Mez81Dmi/2Yk68S', NULL, '09356790848', 'gxgcc', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-04 07:08:02', '2026-02-04 07:08:02'),
(9, 'benjoy d. lipanag', 'lipangbenjoy41@gmail.com', '$2y$10$1q5aaEGjqJYWO2xDjNib2uDaRSzy3KSdp1lICfIkNi/vE9mNF.F.W', NULL, '08935858984954', '', 'light', 'en', 'Asia/Manila', 0, 1, '2026-02-05 06:21:23', '2026-02-05 06:16:21', '2026-02-05 06:21:23'),
(10, 'maka uplot', 'admin123@oinktrade.com', '$2y$10$x4WWhdB/8MKfsazZiCxZSOvx58wTNYfakY6l4UlKyBH3q1DzRRQwa', NULL, '09383844584', 'jxshsdh', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-05 06:25:05', '2026-02-05 06:25:05');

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
(222, 9, 'create_admin', 'Created new admin account: maka uplot (admin123@oinktrade.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-05 06:25:05');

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
(1, 1, 'Super Admin', 'admin@ojtjourney.com', 'Admin@123', '2026-01-30 06:10:54', '2026-01-30 06:10:54'),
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
(80, 37, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'hakdog\'. Priority: Medium', 1, '{\"task_id\":46,\"task_title\":\"hakdog\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 04:57:07', '2026-02-05 04:59:24'),
(81, NULL, 2, 'task_updated', 'Task Accepted', 'Student jhon cena doe (jhonjanny@gmail.com) has accepted the task: \'hakdog\'', 0, '{\"task_id\":46,\"task_title\":\"hakdog\",\"student_id\":37,\"student_name\":\"jhon cena doe\",\"student_email\":\"jhonjanny@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\"}', '2026-02-05 04:59:24', NULL),
(82, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'eccomerce system\'. Priority: Medium', 0, '{\"task_id\":47,\"task_title\":\"eccomerce system\",\"due_date\":\"2026-07-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:14:03', NULL),
(83, 37, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'eccomerce system\'. Priority: Medium', 0, '{\"task_id\":48,\"task_title\":\"eccomerce system\",\"due_date\":\"2026-07-12\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:14:03', NULL),
(84, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bonjing\'. Priority: Medium', 0, '{\"task_id\":49,\"task_title\":\"bonjing\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:20:06', NULL),
(85, 37, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bonjing\'. Priority: Medium', 0, '{\"task_id\":50,\"task_title\":\"bonjing\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"Bench Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:20:06', NULL),
(86, 36, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'makakigwa\'. Priority: Medium', 0, '{\"task_id\":51,\"task_title\":\"makakigwa\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. lipanag\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:22:20', NULL),
(87, 38, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'makakigwa\'. Priority: Medium', 0, '{\"task_id\":52,\"task_title\":\"makakigwa\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. lipanag\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:22:20', NULL),
(88, 37, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'makakigwa\'. Priority: Medium', 0, '{\"task_id\":53,\"task_title\":\"makakigwa\",\"due_date\":\"2026-02-06\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. lipanag\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-07\"}', '2026-02-05 06:22:20', NULL);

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
(110, 37, 46, 'gtm dor', 'jxj', '2026-02-06', 'completed', 4, 'sd', 'kcik', '6984243399059_1770267699.png', '[\"6984243399059_1770267699.png\"]', '2026-02-05 05:01:39', '2026-02-05 05:01:39');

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
(46, 'hakdog', 'jxj', 'in_progress', 'medium', 37, 'student', 2, NULL, '2026-02-06', 0.00, 4.00, 25, 'ksxd', NULL, NULL, '2026-02-05 04:57:07', '2026-02-05 05:01:39', NULL, '2026-02-05 04:59:24', 'accepted', '', 0),
(51, 'makakigwa', 'jsj', 'pending', 'medium', 36, 'student', 9, NULL, '2026-02-06', 0.00, 0.00, 0, 'kaxsk', NULL, NULL, '2026-02-05 06:22:20', '2026-02-05 06:22:20', NULL, NULL, 'pending', NULL, 0),
(52, 'makakigwa', 'jsj', 'pending', 'medium', 38, 'student', 9, NULL, '2026-02-06', 0.00, 0.00, 0, 'kaxsk', NULL, NULL, '2026-02-05 06:22:20', '2026-02-05 06:22:20', NULL, NULL, 'pending', NULL, 0),
(53, 'makakigwa', 'jsj', 'pending', 'medium', 37, 'student', 9, NULL, '2026-02-06', 0.00, 0.00, 0, 'kaxsk', NULL, NULL, '2026-02-05 06:22:20', '2026-02-05 06:22:20', NULL, NULL, 'pending', NULL, 0);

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
(66, 46, 2, NULL, 'created', 'Task \'hakdog\' created and assigned to student', NULL, NULL, '2026-02-05 04:57:07'),
(67, 46, NULL, 37, 'accept', 'Task accepted by student', NULL, NULL, '2026-02-05 04:59:24'),
(72, 51, 9, NULL, 'created', 'Task \'makakigwa\' created and assigned to student', NULL, NULL, '2026-02-05 06:22:20'),
(73, 52, 9, NULL, 'created', 'Task \'makakigwa\' created and assigned to student', NULL, NULL, '2026-02-05 06:22:20'),
(74, 53, 9, NULL, 'created', 'Task \'makakigwa\' created and assigned to student', NULL, NULL, '2026-02-05 06:22:20');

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
(37, 'jhon cena doe', 'jhonjanny@gmail.com', '$2y$10$o0ujvJJSFupbQ88sbvCGfOHlpeO1zfm5hitQQraJTLsGItZQHs37q', 'student', NULL, NULL, NULL, NULL, NULL, '2026-02-05 04:29:30', '2026-02-05 04:29:30', NULL, NULL, NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 400),
(38, 'chrisinte falls', 'christine@gmail.com', '$2y$10$2kk0tY.ZdtsHWmZvgDyRr.fU2N/b2RrDAbcYuRT6XLhUiP6qg3K5.', 'student', NULL, NULL, NULL, NULL, NULL, '2026-02-05 06:21:01', '2026-02-05 06:21:01', NULL, NULL, NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 120);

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
(18, 37, 'jhon cena doe', 'jhonjanny@gmail.com', 'jhong@1342', '2026-02-05 04:29:30', '2026-02-05 04:29:30'),
(19, 38, 'chrisinte falls', 'christine@gmail.com', 'chrsina@11falls', '2026-02-05 06:21:01', '2026-02-05 06:21:01');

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `ojt_entries`
--
ALTER TABLE `ojt_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

--
-- AUTO_INCREMENT for table `saved_reports`
--
ALTER TABLE `saved_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `task_activity_log`
--
ALTER TABLE `task_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `user_credentials`
--
ALTER TABLE `user_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `user_groups`
--
ALTER TABLE `user_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `user_group_members`
--
ALTER TABLE `user_group_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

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
