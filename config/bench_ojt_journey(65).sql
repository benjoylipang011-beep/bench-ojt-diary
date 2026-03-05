-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 01, 2026 at 11:02 AM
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ui_prefs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ui_prefs`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `profile_picture`, `phone`, `bio`, `theme`, `language`, `timezone`, `is_super_admin`, `is_active`, `last_login`, `created_at`, `updated_at`, `ui_prefs`) VALUES
(1, 'Super Admin', 'admin@bench.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'Super Administrator', 'light', 'en', 'Asia/Manila', 1, 1, '2026-02-08 05:36:44', '2026-02-08 05:36:02', '2026-02-08 05:36:44', NULL),
(2, 'Bench Admin', 'benchadmin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'Regular Administrator', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-08 05:36:02', '2026-02-08 05:36:02', NULL),
(3, 'benjoy d. Lipang', 'lipangbenjoy41@gmail.com', '$2y$10$1qYDsHY8InZQtMj6Vi2v8OSRLeAcrhFlSWvwNK.kmtuYi0uW0PPMy', '/uploads/profile_pictures/admin_3_1770779308.png', '09356790848', 'im future innovator', 'light', 'en', 'Asia/Manila', 0, 1, '2026-02-26 01:45:24', '2026-02-08 05:37:26', '2026-02-26 01:45:24', '{\"att_ctrl_hidden\":\"false\"}'),
(4, 'jhon cena', 'jhoncena@gmail.com', '$2y$10$T23gX0e3qiyfHLxABi8nOuRHbXU4/WSFHRBu3oON7V/FBd3859vZ2', NULL, '09356790848', 'jsjsdjsdjsddsjdj', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-11 02:10:47', '2026-02-11 02:10:47', NULL);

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
(307, 1, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:36:44'),
(308, 1, 'create_admin', 'Created new admin account: benjoy d. Lipang (lipangbenjoy41@gmail.com)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:37:26'),
(309, 1, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:37:29'),
(310, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:37:47'),
(311, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:39:05'),
(312, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:41:09'),
(313, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:42:12'),
(314, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:42:35'),
(315, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:44:00'),
(316, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 05:46:17'),
(317, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 05:48:20'),
(318, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 09:41:22'),
(319, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:44:55'),
(320, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:45:22'),
(321, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:47:11'),
(322, 3, 'backup_created', 'Database backup created: backup_bench_ojt_journey_2026-02-08_17-48-30.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:48:30'),
(323, 3, 'backup_downloaded', 'Downloaded backup: backup_bench_ojt_journey_2026-02-08_17-48-30.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:48:30'),
(324, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:48:39'),
(325, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 11:28:30'),
(326, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 11:28:56'),
(327, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 13:51:54'),
(328, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 13:54:07'),
(329, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 13:59:14'),
(330, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 13:59:23'),
(331, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 14:00:01'),
(332, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 14:05:54'),
(333, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 14:06:36'),
(334, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 00:33:03'),
(335, 3, 'profile_picture_update', 'Profile picture updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 01:12:09'),
(336, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 01:12:16'),
(337, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 01:55:30'),
(338, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 02:26:11'),
(339, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 02:26:27'),
(340, 3, 'profile_picture_update', 'Profile picture updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 02:36:25'),
(341, 3, 'backup_created', 'Database backup created: backup_bench_ojt_journey_2026-02-09_11-10-21.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 03:10:21'),
(342, 3, 'backup_downloaded', 'Downloaded backup: backup_bench_ojt_journey_2026-02-09_11-10-21.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 03:10:21'),
(343, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-09 05:03:32'),
(344, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 06:21:19'),
(345, 3, 'login', 'Admin logged in successfully', '192.168.0.108', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-09 07:30:47'),
(346, 3, 'logout', 'Admin logged out', '192.168.0.108', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-09 07:32:08'),
(347, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 08:34:42'),
(348, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-10 12:45:59'),
(349, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-10 12:46:39'),
(350, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 00:58:03'),
(351, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 00:58:37'),
(352, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 00:58:50'),
(353, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 00:59:23'),
(354, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 03:08:14'),
(355, 3, 'profile_picture_update', 'Profile picture updated', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 03:08:28'),
(356, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 03:08:42'),
(357, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-11 05:59:01'),
(358, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-11 05:59:06'),
(359, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-11 06:11:14'),
(360, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-12 01:16:20'),
(361, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-12 02:20:55'),
(362, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-17 06:41:30'),
(363, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-20 06:40:08'),
(364, 3, 'edit_attendance', 'Edited attendance record ID: 26 | Check In: 2026-02-18 08:34:00 | Check Out: 2026-02-18 17:00:00 | Status: present', '127.0.0.1', NULL, '2026-02-20 06:56:57'),
(365, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-20 06:57:37'),
(366, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-20 06:58:28'),
(367, 3, 'edit_attendance', 'Edited attendance record ID: 25 | Check In: 2026-02-13 11:34:00 | Check Out: N/A | Status: absent', '127.0.0.1', NULL, '2026-02-20 06:58:51'),
(368, 3, 'edit_attendance', 'Edited attendance record ID: 24 | Check In: 2026-02-11 14:09:00 | Check Out: N/A | Status: absent', '127.0.0.1', NULL, '2026-02-20 06:59:45'),
(369, 3, 'edit_attendance', 'Edited attendance record ID: 25 | Check In: 2026-02-13 11:34:00 | Check Out: N/A | Status: present', '127.0.0.1', NULL, '2026-02-20 07:00:18'),
(370, 3, 'edit_attendance', 'Edited attendance record ID: 24 | Check In: 2026-02-11 14:09:00 | Check Out: 2026-02-11 17:00:00 | Status: late', '127.0.0.1', NULL, '2026-02-20 07:01:03'),
(371, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-20 08:02:00 | Check Out: N/A | Status: present', '127.0.0.1', NULL, '2026-02-20 07:06:17'),
(372, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-12 08:12:00 | Check Out: 2026-02-12 17:23:00 | Status: present', '127.0.0.1', NULL, '2026-02-20 07:07:26'),
(373, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-20 07:07:39'),
(374, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-20 07:30:03'),
(375, 3, 'edit_attendance', 'Edited attendance record ID: 27 | Check In: 2026-02-20 00:00:00 | Check Out: 2026-02-20 12:00:00 | Status: present', '::1', NULL, '2026-02-20 07:34:13'),
(376, 3, 'edit_attendance', 'Edited attendance record ID: 27 | Check In: 2026-02-20 00:00:00 | Check Out: 2026-02-20 12:00:00 | Status: absent', '::1', NULL, '2026-02-20 07:34:23'),
(377, 3, 'edit_attendance', 'Edited attendance record ID: 27 | Check In: 2026-02-20 00:00:00 | Check Out: 2026-02-20 12:00:00 | Status: present', '::1', NULL, '2026-02-20 07:37:09'),
(378, 3, 'edit_attendance', 'Edited attendance record ID: 27 | Check In: 2026-02-20 00:00:00 | Check Out: N/A | Status: absent', '::1', NULL, '2026-02-20 07:39:41'),
(379, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-12 00:00:00 | Check Out: N/A | Status: absent', '::1', NULL, '2026-02-20 07:44:39'),
(380, 3, 'edit_attendance', 'Edited attendance record ID: 29 | Check In: 2026-02-11 00:00:00 | Check Out: N/A | Status: absent', '::1', NULL, '2026-02-20 07:51:16'),
(381, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-08 00:00:00 | Check Out: N/A | Status: excused', '::1', NULL, '2026-02-20 07:51:28'),
(382, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-01-01 08:00:00 | Check Out: 2026-01-01 17:00:00 | Status: present', '::1', NULL, '2026-02-20 08:01:32'),
(383, 3, 'edit_attendance', 'Edited attendance record ID: 30 | Check In: 2026-02-08 00:00:00 | Check Out: N/A | Status: excused', '::1', NULL, '2026-02-20 08:01:52'),
(384, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-17 00:00:00 | Check Out: N/A | Status: holiday', '::1', NULL, '2026-02-20 08:12:18'),
(385, 3, 'edit_attendance', 'Edited attendance record ID: 32 | Check In: 2026-02-17 00:00:00 | Check Out: N/A | Status: holiday', '::1', NULL, '2026-02-20 08:15:53'),
(386, 3, 'edit_attendance', 'Edited attendance record ID: 29 | Check In: 2026-02-01 08:00:00 | Check Out: 2026-02-01 17:00:00 | Status: present', '::1', NULL, '2026-02-20 09:09:55'),
(387, 3, 'edit_attendance', 'Edited attendance record ID: 30 | Check In: 2026-02-04 08:00:00 | Check Out: 2026-02-04 17:00:00 | Status: present', '::1', NULL, '2026-02-20 09:10:34'),
(388, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-17 08:12:00 | Check Out: 2026-02-17 17:00:00 | Status: present', '::1', NULL, '2026-02-20 09:11:55'),
(389, 3, 'edit_attendance', 'Edited attendance record ID: 27 | Check In: 2026-02-20 08:14:00 | Check Out: 2026-02-20 17:00:00 | Status: present', '::1', NULL, '2026-02-20 09:15:46'),
(390, 3, 'edit_attendance', 'Edited attendance record ID: 32 | Check In: 2026-02-17 08:00:00 | Check Out: 2026-02-17 17:34:00 | Status: present', '::1', NULL, '2026-02-20 09:38:36'),
(391, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 05:25:51'),
(392, 3, 'edit_attendance', 'Edited attendance record ID: 32 | Check In: 2026-02-16 08:00:00 | Check Out: 2026-02-16 17:34:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 05:28:07'),
(393, 3, 'edit_attendance', 'Edited attendance record ID: 24 | Check In: 2026-02-11 14:09:00 | Check Out: 2026-02-11 17:00:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 05:37:32'),
(394, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-03 09:00:00 | Check Out: 2026-02-03 17:00:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 05:40:37'),
(395, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-05 07:45:00 | Check Out: 2026-02-05 16:59:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 05:41:36'),
(396, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-19 00:00:00 | Check Out: N/A | Status: absent', '127.0.0.1', NULL, '2026-02-21 05:44:08'),
(397, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-09 07:50:00 | Check Out: 2026-02-09 17:06:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 05:45:32'),
(398, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-10 08:06:00 | Check Out: 2026-02-10 17:06:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 05:46:14'),
(399, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 05:47:32'),
(400, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 06:16:58'),
(401, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 07:54:43'),
(402, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 08:00:49'),
(403, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-02 08:09:00 | Check Out: 2026-02-02 16:50:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 08:01:27'),
(404, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 08:01:33'),
(405, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 08:02:30'),
(406, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-02 08:09:00 | Check Out: 2026-02-02 17:06:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 08:03:15'),
(407, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-02 07:56:00 | Check Out: 2026-02-02 18:07:00 | Status: present', '127.0.0.1', NULL, '2026-02-21 08:04:32'),
(408, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 08:07:40'),
(409, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 07:40:22'),
(410, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-22 10:12:00 | Check Out: 2026-02-22 15:44:00 | Status: present', '127.0.0.1', NULL, '2026-02-22 07:44:50'),
(411, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 07:46:57'),
(412, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 07:55:32'),
(413, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 08:02:07'),
(414, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 08:02:15'),
(415, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 00:00:00 | Check Out: N/A | Status: excused', '127.0.0.1', NULL, '2026-02-22 08:03:54'),
(416, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:00:00 | Check Out: 2026-02-22 17:00:00 | Status: present', '127.0.0.1', NULL, '2026-02-22 08:14:18'),
(417, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 00:00:00 | Check Out: N/A | Status: absent', '127.0.0.1', NULL, '2026-02-22 08:14:32'),
(418, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:10:00 | Check Out: 2026-02-22 17:00:00 | Status: holiday', '127.0.0.1', NULL, '2026-02-22 08:15:56'),
(419, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:10:00 | Check Out: 2026-02-22 17:00:00 | Status: excused', '127.0.0.1', NULL, '2026-02-22 08:16:16'),
(420, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:10:00 | Check Out: 2026-02-22 17:00:00 | Status: holiday', '127.0.0.1', NULL, '2026-02-22 08:16:29'),
(421, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:10:00 | Check Out: 2026-02-22 17:00:00 | Status: excused', '127.0.0.1', NULL, '2026-02-22 08:22:54'),
(422, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 00:00:00 | Check Out: N/A | Status: holiday', '127.0.0.1', NULL, '2026-02-22 08:23:07'),
(423, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:10:00 | Check Out: 2026-02-22 17:00:00 | Status: excused', '127.0.0.1', NULL, '2026-02-22 08:25:19'),
(424, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 00:00:00 | Check Out: N/A | Status: absent', '127.0.0.1', NULL, '2026-02-22 08:25:30'),
(425, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 08:10:00 | Check Out: 2026-02-22 17:00:00 | Status: excused', '127.0.0.1', NULL, '2026-02-22 08:25:57'),
(426, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 00:00:00 | Check Out: N/A | Status: absent', '127.0.0.1', NULL, '2026-02-22 08:26:17'),
(427, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-01-02 08:10:00 | Check Out: 2026-01-02 17:00:00 | Status: present', '127.0.0.1', NULL, '2026-02-22 08:27:03'),
(428, 3, 'edit_attendance', 'Edited attendance record ID: 43 | Check In: 2026-02-22 00:00:00 | Check Out: N/A | Status: holiday', '127.0.0.1', NULL, '2026-02-22 08:32:07'),
(429, 3, 'edit_attendance', 'Edited attendance record ID: 44 | Check In: 2026-01-02 00:00:00 | Check Out: N/A | Status: holiday', '127.0.0.1', NULL, '2026-02-22 08:32:25'),
(430, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-01-03 00:00:00 | Check Out: N/A | Status: suspended', '127.0.0.1', NULL, '2026-02-22 08:58:25'),
(431, 3, 'delete_attendance', 'Deleted attendance record ID: 45', '127.0.0.1', NULL, '2026-02-22 09:06:22'),
(432, 3, 'delete_attendance', 'Deleted attendance record ID: 31', '127.0.0.1', NULL, '2026-02-22 09:06:33'),
(433, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 09:23:41'),
(434, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-22 09:26:26'),
(435, 3, 'edit_attendance', 'Edited attendance record ID: 42 | Check In: 2026-02-02 08:10:00 | Check Out: 2026-02-02 17:00:00 | Status: excused', '::1', NULL, '2026-02-22 09:26:59'),
(436, 3, 'edit_attendance', 'Edited attendance record ID: 34 | Check In: 2026-02-03 00:00:00 | Check Out: N/A | Status: holiday', '::1', NULL, '2026-02-22 09:27:09'),
(437, 3, 'edit_attendance', 'Edited attendance record ID: 41 | Check In: 2026-02-02 00:00:00 | Check Out: N/A | Status: suspended', '::1', NULL, '2026-02-22 09:28:11'),
(438, 3, 'delete_attendance', 'Deleted attendance record ID: 40', '::1', NULL, '2026-02-22 09:28:22'),
(439, 3, 'delete_attendance', 'Deleted attendance record ID: 42', '::1', NULL, '2026-02-22 09:28:34'),
(440, 3, 'edit_attendance', 'Edited attendance record ID: 29 | Check In: 2026-02-01 08:00:00 | Check Out: 2026-02-01 17:00:00 | Status: late', '::1', NULL, '2026-02-22 09:28:56'),
(441, 3, 'edit_attendance', 'Edited attendance record ID: 30 | Check In: 2026-02-04 08:10:00 | Check Out: 2026-02-04 17:00:00 | Status: excused', '::1', NULL, '2026-02-22 09:32:14'),
(442, 3, 'edit_attendance', 'Edited attendance record ID: 35 | Check In: 2026-02-05 00:00:00 | Check Out: N/A | Status: absent', '::1', NULL, '2026-02-22 09:32:46'),
(443, 3, 'edit_attendance', 'Edited attendance record ID: 29 | Check In: 2026-02-01 00:00:00 | Check Out: N/A | Status: holiday', '::1', NULL, '2026-02-22 09:44:38'),
(444, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-06-02 10:00:00 | Check Out: 2026-06-02 18:00:00 | Status: present', '::1', NULL, '2026-02-22 09:58:36'),
(445, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-06 11:00:00 | Check Out: 2026-02-06 18:00:00 | Status: present', '::1', NULL, '2026-02-22 10:00:06'),
(446, 3, 'logout', 'Admin logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-22 10:13:20'),
(447, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:24:14'),
(448, 3, 'delete_attendance', 'Deleted attendance record ID: 46', '127.0.0.1', NULL, '2026-02-24 13:37:36'),
(449, 3, 'delete_attendance', 'Deleted attendance record ID: 27', '127.0.0.1', NULL, '2026-02-24 13:37:52'),
(450, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:38:29'),
(451, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:43:43'),
(452, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:44:00'),
(453, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:44:37'),
(454, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:49:59'),
(455, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:50:05'),
(456, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:50:37'),
(457, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:52:23'),
(458, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:56:21'),
(459, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:56:27'),
(460, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:56:42'),
(461, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:56:48'),
(462, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:02:35'),
(463, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:02:44'),
(464, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:05:14'),
(465, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:05:38'),
(466, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:07:55'),
(467, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:08:25'),
(468, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:08:57'),
(469, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:09:11'),
(470, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:12:28'),
(471, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:12:36'),
(472, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:12:51'),
(473, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:15:57'),
(474, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:16:27'),
(475, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:16:33'),
(476, 3, 'logout', 'Admin logged out', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:17:00'),
(477, 3, 'login', 'Admin logged in successfully', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:17:05'),
(478, 3, 'login', 'Admin logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-26 01:45:24'),
(479, 3, 'edit_attendance', 'Edited attendance record ID: 47 | Check In: 2026-02-06 11:00:00 | Lunch Out: 2026-02-06 12:00:00 | Lunch In: 2026-02-06 13:00:00 | Check Out: 2026-02-06 18:00:00 | Status: present', '::1', NULL, '2026-02-26 02:00:46'),
(480, 3, 'delete_attendance', 'Deleted attendance record ID: 47', '::1', NULL, '2026-02-26 02:01:21'),
(481, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-06 08:00:00 | Lunch Out: 2026-02-06 12:00:00 | Lunch In: 2026-02-06 13:00:00 | Check Out: 2026-02-26 17:00:00 | Status: present', '::1', NULL, '2026-02-26 02:02:01'),
(482, 3, 'delete_attendance', 'Deleted attendance record ID: 50', '::1', NULL, '2026-02-26 02:04:03'),
(483, 3, 'add_attendance', 'Added attendance record for user ID: 57 | Check In: 2026-02-06 08:00:00 | Lunch Out: 2026-02-06 12:00:00 | Lunch In: 2026-02-06 12:00:00 | Check Out: 2026-02-26 17:00:00 | Status: present', '::1', NULL, '2026-02-26 02:04:44'),
(484, 3, 'edit_attendance', 'Edited attendance record ID: 51 | Check In: 2026-02-06 08:00:00 | Lunch Out: 2026-02-06 12:00:00 | Lunch In: 2026-02-06 13:00:00 | Check Out: 2026-02-26 17:00:00 | Status: present', '::1', NULL, '2026-02-26 02:11:10'),
(485, 3, 'edit_attendance', 'Edited attendance record ID: 28 | Check In: 2026-02-12 08:12:00 | Lunch Out: 2026-02-12 12:00:00 | Lunch In: 2026-02-12 13:00:00 | Check Out: 2026-02-12 17:23:00 | Status: present', '::1', NULL, '2026-02-26 02:27:03'),
(486, 3, 'delete_attendance', 'Deleted attendance record ID: 51', '::1', NULL, '2026-02-26 02:27:37'),
(487, 3, 'edit_attendance', 'Edited attendance record ID: 35 | Check In: 2026-02-05 08:00:00 | Lunch Out: 2026-02-05 12:00:00 | Lunch In: 2026-02-05 13:00:00 | Check Out: 2026-02-05 17:00:00 | Status: present', '::1', NULL, '2026-02-26 02:29:12'),
(488, 3, 'edit_attendance', 'Edited attendance record ID: 35 | Check In: 2026-02-05 07:00:00 | Lunch Out: 2026-02-05 12:00:00 | Lunch In: 2026-02-05 13:00:00 | Check Out: 2026-02-05 17:00:00 | Status: present', '::1', NULL, '2026-02-26 02:29:29'),
(489, 3, 'edit_attendance', 'Edited attendance record ID: 35 | Check In: 2026-02-05 07:50:00 | Lunch Out: 2026-02-05 12:00:00 | Lunch In: 2026-02-05 13:00:00 | Check Out: 2026-02-05 17:00:00 | Status: present', '::1', NULL, '2026-02-26 02:29:42'),
(490, 3, 'delete_attendance', 'Deleted attendance record ID: 49', '::1', NULL, '2026-02-26 05:59:45'),
(491, 3, 'delete_attendance', 'Deleted attendance record ID: 52', '::1', NULL, '2026-02-26 06:00:58'),
(492, 3, 'delete_attendance', 'Deleted attendance record ID: 53', '::1', NULL, '2026-02-26 06:02:17'),
(493, 3, 'edit_attendance', 'Edited attendance record ID: 54 | Check In: 2026-02-26 08:00:00 | Lunch Out: 2026-02-26 12:00:00 | Lunch In: 2026-02-26 13:00:00 | Check Out: N/A | Status: present', '::1', NULL, '2026-02-26 06:03:29'),
(494, 3, 'edit_attendance', 'Edited attendance record ID: 54 | Check In: 2026-02-26 00:00:00 | Lunch Out: N/A | Lunch In: N/A | Check Out: N/A | Status: holiday', '::1', NULL, '2026-02-26 06:04:28');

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
(9, 1, 'superadmin', 'admin@bench.com', 'password', '2026-02-08 05:36:02', '2026-02-08 05:36:02'),
(10, 2, 'benchadmin', 'benchadmin@gmail.com', 'password', '2026-02-08 05:36:02', '2026-02-08 05:36:02');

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
  `lunch_out` datetime DEFAULT NULL COMMENT 'Lunch checkout time (~12:00 PM)',
  `lunch_in` datetime DEFAULT NULL COMMENT 'Lunch check-in time (~1:00 PM)',
  `location_lat` decimal(10,8) DEFAULT NULL,
  `location_lng` decimal(11,8) DEFAULT NULL,
  `accuracy` decimal(5,2) DEFAULT NULL,
  `status` enum('present','absent','late','excused') DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `check_in_date` date GENERATED ALWAYS AS (cast(`check_in` as date)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `ojt_entry_id`, `check_in`, `check_out`, `lunch_out`, `lunch_in`, `location_lat`, `location_lng`, `accuracy`, `status`, `notes`, `created_at`) VALUES
(24, 57, NULL, '2026-02-11 14:09:00', '2026-02-11 17:00:00', NULL, NULL, 8.45455929, 124.62316492, 94.00, 'present', NULL, '2026-02-11 06:09:53'),
(25, 57, NULL, '2026-02-13 11:34:00', NULL, NULL, NULL, 8.45459538, 124.62313846, 82.00, 'present', NULL, '2026-02-13 03:34:30'),
(26, 57, NULL, '2026-02-18 08:34:00', '2026-02-18 17:00:00', NULL, NULL, 8.45470199, 124.62324250, 88.00, 'present', NULL, '2026-02-18 00:34:07'),
(28, 57, NULL, '2026-02-12 08:12:00', '2026-02-12 17:23:00', '2026-02-12 12:00:00', '2026-02-12 13:00:00', NULL, NULL, NULL, 'present', NULL, '2026-02-20 07:07:26'),
(29, 57, NULL, '2026-02-01 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__holiday__', '2026-02-20 07:44:39'),
(30, 57, NULL, '2026-02-04 08:10:00', '2026-02-04 17:00:00', NULL, NULL, NULL, NULL, NULL, 'excused', NULL, '2026-02-20 07:51:28'),
(32, 57, NULL, '2026-02-16 08:00:00', '2026-02-16 17:34:00', NULL, NULL, NULL, NULL, NULL, 'present', NULL, '2026-02-20 08:12:18'),
(33, 57, NULL, '2026-02-17 08:12:00', '2026-02-17 17:00:00', NULL, NULL, NULL, NULL, NULL, 'present', NULL, '2026-02-20 09:11:55'),
(34, 57, NULL, '2026-02-03 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__holiday__', '2026-02-21 05:40:37'),
(35, 57, NULL, '2026-02-05 07:50:00', '2026-02-05 17:00:00', '2026-02-05 12:00:00', '2026-02-05 13:00:00', NULL, NULL, NULL, 'present', NULL, '2026-02-21 05:41:36'),
(36, 57, NULL, '2026-02-19 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', NULL, '2026-02-21 05:44:08'),
(37, 57, NULL, '2026-02-09 07:50:00', '2026-02-09 17:06:00', NULL, NULL, NULL, NULL, NULL, 'present', NULL, '2026-02-21 05:45:32'),
(38, 57, NULL, '2026-02-10 08:06:00', '2026-02-10 17:06:00', NULL, NULL, NULL, NULL, NULL, 'present', NULL, '2026-02-21 05:46:14'),
(39, 57, NULL, '2026-02-21 15:55:28', NULL, NULL, NULL, 8.45473302, 124.62348923, 94.00, 'present', NULL, '2026-02-21 07:55:28'),
(41, 57, NULL, '2026-02-02 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__suspended__', '2026-02-21 08:03:15'),
(43, 57, NULL, '2026-02-22 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__holiday__', '2026-02-22 07:44:50'),
(44, 57, NULL, '2026-01-02 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__holiday__', '2026-02-22 08:27:03'),
(48, 57, NULL, '2026-02-24 09:57:12', NULL, NULL, NULL, 8.45476535, 124.62350003, 95.00, 'present', NULL, '2026-02-24 01:57:12'),
(54, 57, NULL, '2026-02-26 00:00:00', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__holiday__', '2026-02-26 06:02:22'),
(55, 57, NULL, '2026-03-01 17:27:33', NULL, NULL, NULL, NULL, NULL, NULL, 'absent', '__auto_absent__', '2026-03-01 09:27:33');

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
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `attempt_type` enum('user','admin') NOT NULL DEFAULT 'user',
  `successful` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `user_agent`, `attempt_type`, `successful`, `created_at`) VALUES
(85, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-11 03:08:14'),
(86, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-11 05:59:01'),
(87, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-11 06:11:14'),
(88, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-12 01:16:20'),
(89, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-13 23:15:06'),
(90, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-17 06:41:30'),
(91, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-20 06:40:08'),
(92, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-20 06:58:28'),
(93, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 'admin', 1, '2026-02-20 07:30:02'),
(94, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-21 05:25:51'),
(95, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-21 06:16:58'),
(96, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-21 08:00:49'),
(97, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-21 08:02:30'),
(98, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-22 07:40:22'),
(99, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-22 07:55:32'),
(100, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-22 08:02:15'),
(101, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 'admin', 1, '2026-02-22 09:26:26'),
(102, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:24:14'),
(103, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:43:43'),
(104, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:44:37'),
(105, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:50:05'),
(106, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:52:23'),
(107, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:56:27'),
(108, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 13:56:48'),
(109, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:02:44'),
(110, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:05:38'),
(111, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:08:25'),
(112, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:09:11'),
(113, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:12:36'),
(114, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:15:57'),
(115, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:16:32'),
(116, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-24 14:17:05'),
(117, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 'admin', 1, '2026-02-26 01:45:24');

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
(158, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'ojtdiary\'', 0, '{\"task_id\":102,\"task_title\":\"ojtdiary\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\"}', '2026-02-08 05:45:04', NULL),
(160, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'mocha koko\'', 0, '{\"task_id\":103,\"task_title\":\"mocha koko\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-05-10\",\"priority\":\"high\"}', '2026-02-08 09:47:49', NULL),
(165, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'bentol\'', 0, '{\"task_id\":105,\"task_title\":\"bentol\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\"}', '2026-02-08 13:52:32', NULL),
(170, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'ks\'', 0, '{\"task_id\":109,\"task_title\":\"ks\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\"}', '2026-02-09 00:22:09', NULL),
(172, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'morning eccommerce\'', 0, '{\"task_id\":112,\"task_title\":\"morning eccommerce\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-16\",\"priority\":\"medium\"}', '2026-02-09 00:35:40', NULL),
(177, NULL, 3, 'task_updated', 'Task Accepted', 'Student Ben joy D. Lipang (lipangbenjoy41@gmail.com) has accepted the task: \'ojt eccomerce\'', 0, '{\"task_id\":114,\"task_title\":\"ojt eccomerce\",\"student_id\":53,\"student_name\":\"Ben joy D. Lipang\",\"student_email\":\"lipangbenjoy41@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-10\",\"priority\":\"high\"}', '2026-02-09 03:07:48', NULL),
(180, NULL, 3, 'task_updated', 'Task Rejected', 'Student Ben joy D. Lipang (lipangbenjoy41@gmail.com) has rejected the task: \'nnnf\' - Reason: i dont want that taks', 0, '{\"task_id\":117,\"task_title\":\"nnnf\",\"student_id\":53,\"student_name\":\"Ben joy D. Lipang\",\"student_email\":\"lipangbenjoy41@gmail.com\",\"action\":\"reject\",\"note\":\"i dont want that taks\",\"due_date\":\"2026-02-10\",\"priority\":\"medium\"}', '2026-02-09 06:19:39', NULL),
(182, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'ojt eccomerce\'', 0, '{\"task_id\":115,\"task_title\":\"ojt eccomerce\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-10\",\"priority\":\"high\"}', '2026-02-10 03:34:26', NULL),
(184, NULL, 3, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy41@gmail.com) has accepted the task: \'bencch ojt diary\'', 0, '{\"task_id\":120,\"task_title\":\"bencch ojt diary\",\"student_id\":57,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy41@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-12\",\"priority\":\"medium\"}', '2026-02-11 06:12:36', NULL),
(187, 57, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'vcv\'. Priority: Medium', 1, '{\"task_id\":123,\"task_title\":\"vcv\",\"due_date\":\"2026-02-13\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-14\",\"group_id\":null,\"group_name\":\"\",\"is_group_project\":false}', '2026-02-12 01:28:25', '2026-02-12 01:36:53'),
(188, NULL, 3, 'task_updated', 'Task Accepted', 'Student benjoy d. Lipang (lipangbenjoy41@gmail.com) has accepted the task: \'vcv\'', 0, '{\"task_id\":123,\"task_title\":\"vcv\",\"student_id\":57,\"student_name\":\"benjoy d. Lipang\",\"student_email\":\"lipangbenjoy41@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-13\",\"priority\":\"medium\"}', '2026-02-12 01:36:53', NULL);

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
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL COMMENT 'Admin ID who approved/rejected',
  `approval_date` timestamp NULL DEFAULT NULL COMMENT 'When entry was approved/rejected',
  `approval_note` text DEFAULT NULL COMMENT 'Admin note for rejection/approval',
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

INSERT INTO `ojt_entries` (`id`, `user_id`, `task_id`, `title`, `description`, `entry_date`, `status`, `approval_status`, `approved_by`, `approval_date`, `approval_note`, `hours_spent`, `supervisor`, `skills`, `image_path`, `image_paths`, `created_at`, `updated_at`) VALUES
(193, 57, NULL, 'jxdj', 'lsl', '2026-02-17', 'completed', 'pending', NULL, NULL, NULL, 12, NULL, NULL, NULL, NULL, '2026-02-17 07:11:59', '2026-02-17 07:11:59'),
(194, 57, NULL, 'dfdf', 'dfkdfk', '2026-01-26', 'completed', 'pending', NULL, NULL, NULL, 12, NULL, NULL, NULL, NULL, '2026-02-18 00:33:39', '2026-02-18 01:07:13'),
(195, 57, NULL, 'jdfj', 'ksjcsd', '2026-02-20', 'completed', 'pending', NULL, NULL, NULL, 8, NULL, NULL, NULL, NULL, '2026-02-20 09:44:21', '2026-02-20 09:44:21'),
(196, 57, NULL, 'ksksdksd', 'hahashas', '2026-02-20', 'completed', 'pending', NULL, NULL, NULL, 16, 'jksa', NULL, NULL, NULL, '2026-02-20 09:46:10', '2026-02-20 09:46:10');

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
(5, 'benchadmin@gmail.com', '489178', 'admin', '2026-02-06 19:41:54', 0, '2026-02-06 11:31:54'),
(11, 'ine@gmail.com', '913101', 'user', '2026-02-06 21:32:34', 0, '2026-02-06 13:22:34'),
(29, 'lipangbenjoy41@gmail.com', '220327', 'admin', '2026-02-11 14:31:40', 0, '2026-02-11 06:21:40');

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
-- Table structure for table `security_events`
--

CREATE TABLE `security_events` (
  `id` int(11) NOT NULL,
  `event_type` varchar(50) NOT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `user_id` int(11) DEFAULT NULL,
  `user_type` enum('user','admin') DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `description` text NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `security_events`
--

INSERT INTO `security_events` (`id`, `event_type`, `severity`, `user_id`, `user_type`, `ip_address`, `description`, `metadata`, `created_at`) VALUES
(28, 'failed_login', 'medium', NULL, 'user', '127.0.0.1', 'Failed login attempt for email: lipangbenjoy41@gmail.com', NULL, '2026-02-07 06:34:54'),
(148, 'failed_login', 'medium', NULL, 'user', '127.0.0.1', 'Failed login attempt for email: kim@gmail.com', NULL, '2026-02-07 07:31:03'),
(149, 'failed_login', 'medium', NULL, 'user', '127.0.0.1', 'Failed login attempt for email: mark@gmail.com', NULL, '2026-02-07 07:31:14'),
(150, 'failed_login', 'medium', NULL, 'user', '127.0.0.1', 'Failed login attempt for email: maine@gmail.com', NULL, '2026-02-07 07:31:26'),
(151, 'login_lockout_attempt', 'medium', NULL, 'user', '127.0.0.1', 'Attempted login while locked out: maine@gmail.com', NULL, '2026-02-07 07:33:03'),
(152, 'login_lockout_attempt', 'medium', NULL, 'user', '127.0.0.1', 'Attempted login while locked out: maine@gmail.com', NULL, '2026-02-07 07:33:40'),
(153, 'login_lockout_attempt', 'medium', NULL, 'user', '127.0.0.1', 'Attempted login while locked out: maine@gmail.com', NULL, '2026-02-07 07:33:50'),
(181, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: admin@bench.com', NULL, '2026-02-08 05:36:10'),
(182, 'admin_login', 'low', 1, 'admin', '127.0.0.1', 'Admin logged in: Super Admin', NULL, '2026-02-08 05:36:44'),
(183, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: admin@system.com', NULL, '2026-02-08 05:37:35'),
(184, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 05:37:47'),
(185, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 05:41:09'),
(186, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: lipangbenjoy41@gmail.com', NULL, '2026-02-08 05:42:28'),
(187, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 05:42:35'),
(188, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 05:46:17'),
(189, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 09:41:22'),
(190, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 09:44:55'),
(191, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 09:47:11'),
(192, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: admin123@obx.com', NULL, '2026-02-08 11:28:23'),
(193, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 11:28:30'),
(194, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 13:51:54'),
(195, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 13:59:14'),
(196, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 14:00:01'),
(197, 'failed_login', 'medium', NULL, 'admin', '::1', 'Failed login attempt for email: lipangbenjoy41@gmail.com', NULL, '2026-02-08 14:06:13'),
(198, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-08 14:06:36'),
(199, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 00:33:03'),
(200, 'failed_login', 'medium', NULL, 'admin', '::1', 'Failed login attempt for email: johng@gmail.com', NULL, '2026-02-09 01:54:41'),
(201, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 01:55:30'),
(202, 'settings_changed', 'low', 3, 'admin', '::1', 'Setting \'app_site_title\' was updated', '{\"setting_key\":\"app_site_title\",\"new_value\":\"Bench OJT Journey\",\"group\":\"app\"}', '2026-02-09 01:57:45'),
(203, 'settings_changed', 'low', 3, 'admin', '::1', 'Setting \'app_site_description\' was updated', '{\"setting_key\":\"app_site_description\",\"new_value\":\"On-the-Job Training Management System\",\"group\":\"app\"}', '2026-02-09 01:57:45'),
(204, 'settings_changed', 'low', 3, 'admin', '::1', 'Setting \'app_timezone\' was updated', '{\"setting_key\":\"app_timezone\",\"new_value\":\"Asia\\/Manila\",\"group\":\"app\"}', '2026-02-09 01:57:45'),
(205, 'settings_changed', 'low', 3, 'admin', '::1', 'Setting \'app_date_format\' was updated', '{\"setting_key\":\"app_date_format\",\"new_value\":\"Y-m-d\",\"group\":\"app\"}', '2026-02-09 01:57:45'),
(206, 'settings_changed', 'low', 3, 'admin', '::1', 'Setting \'app_time_format\' was updated', '{\"setting_key\":\"app_time_format\",\"new_value\":\"12h\",\"group\":\"app\"}', '2026-02-09 01:57:45'),
(207, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 02:26:27'),
(208, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 05:03:32'),
(209, 'admin_login', 'low', 3, 'admin', '192.168.0.108', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 07:30:47'),
(210, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 08:34:42'),
(211, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-10 12:45:59'),
(212, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: benchadmin@gmail.com', NULL, '2026-02-11 00:57:55'),
(213, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-11 00:58:03'),
(214, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-11 00:58:50'),
(215, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: admin123@oinktrade.com', NULL, '2026-02-11 00:59:36'),
(216, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: ine@gmail.com', NULL, '2026-02-11 01:02:04'),
(217, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: ine@gmail.com', NULL, '2026-02-11 01:02:17'),
(218, 'login_lockout_attempt', 'medium', NULL, 'admin', '127.0.0.1', 'Attempted login while locked out: admin@system.com', NULL, '2026-02-11 02:01:22'),
(219, 'admin_self_registered', 'high', NULL, 'admin', '127.0.0.1', 'New admin self-registered: jhon cena (jhoncena@gmail.com)', NULL, '2026-02-11 02:10:47'),
(220, 'failed_login', 'medium', NULL, 'admin', '127.0.0.1', 'Failed login attempt for email: benchadmin@gmail.com', NULL, '2026-02-11 02:20:11'),
(221, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-11 03:08:14'),
(222, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-11 05:59:01'),
(223, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-11 06:11:14'),
(224, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-12 01:16:20'),
(225, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-13 23:15:06'),
(226, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-17 06:41:30'),
(227, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-20 06:40:08'),
(228, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-20 06:58:28'),
(229, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-20 07:30:03'),
(230, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-21 05:25:51'),
(231, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-21 06:16:58'),
(232, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-21 08:00:49'),
(233, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-21 08:02:30'),
(234, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-22 07:40:22'),
(235, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-22 07:55:32'),
(236, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-22 08:02:15'),
(237, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-22 09:26:26'),
(238, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:24:14'),
(239, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:43:43'),
(240, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:44:37'),
(241, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:50:05'),
(242, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:52:23'),
(243, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:56:27'),
(244, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 13:56:48'),
(245, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:02:44'),
(246, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:05:38'),
(247, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:08:25'),
(248, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:09:11'),
(249, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:12:36'),
(250, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:15:57'),
(251, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:16:33'),
(252, 'admin_login', 'low', 3, 'admin', '127.0.0.1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-24 14:17:05'),
(253, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-26 01:45:24');

-- --------------------------------------------------------

--
-- Table structure for table `session_logs`
--

CREATE TABLE `session_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('user','admin') NOT NULL DEFAULT 'user',
  `session_id` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ended_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `session_logs`
--

INSERT INTO `session_logs` (`id`, `user_id`, `user_type`, `session_id`, `ip_address`, `user_agent`, `last_activity`, `created_at`, `ended_at`) VALUES
(1, 2, 'admin', 'mhsguq95dckc8d6fi45b8lddb3', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 06:31:33', '2026-02-07 06:31:33', NULL),
(2, 2, 'admin', '82bbd7445vf97q839m91n3ceq8', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 06:39:36', '2026-02-07 06:39:36', NULL),
(3, 2, 'admin', '3ncqdj0q7g1gs5133dhn24g2tb', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 06:40:09', '2026-02-07 06:40:09', NULL),
(4, 2, 'admin', '7ic68bfb6rq0lc3p80pf4s9ga4', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 07:41:34', '2026-02-07 07:41:34', NULL),
(5, 2, 'admin', 'l5lroldaitlk56tbpcq5urdr4a', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 07:50:56', '2026-02-07 07:50:56', NULL),
(6, 14, 'admin', '5ssdfudgm4e4m83dr7j8uulc0e', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 07:51:39', '2026-02-07 07:51:39', NULL),
(7, 2, 'admin', 'desfc0tgmiijnpeco8858hknja', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-07 09:12:23', '2026-02-07 09:12:23', NULL),
(8, 2, 'admin', '55cc3dc84ja4cab4uvab56r7a0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-07 09:21:09', '2026-02-07 09:21:09', NULL),
(9, 2, 'admin', '55cc3dc84ja4cab4uvab56r7a0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-07 09:47:46', '2026-02-07 09:47:46', NULL),
(10, 2, 'admin', '4citt4086svo1fbra6cn6ls3oa', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-07 11:18:19', '2026-02-07 11:18:19', NULL),
(11, 2, 'admin', '6mcqecgbog87ejgbmm3u5mmv1t', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 18:12:53', '2026-02-07 18:12:53', NULL),
(12, 16, 'admin', 'r807issn43u30k5e9ed91enup1', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 18:35:46', '2026-02-07 18:35:46', NULL),
(13, 2, 'admin', 'h0vu74lk7gjhpak0mcvqfn76d2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 23:19:58', '2026-02-07 23:19:58', NULL),
(14, 14, 'admin', 'k3noj2mk5co78m15mrsijh92vs', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 23:41:49', '2026-02-07 23:41:49', NULL),
(15, 2, 'admin', '0scah3ll78evhjcs540isj4d6g', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-07 23:49:21', '2026-02-07 23:49:21', NULL),
(16, 2, 'admin', 'k9v4r2pkr4u9it2vltmrn63de2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-07 23:58:36', '2026-02-07 23:58:36', NULL),
(17, 2, 'admin', 'cb2uqeia44ij8s5hcaf4685lus', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 04:32:38', '2026-02-08 04:32:38', NULL),
(18, 1, 'admin', 'fr20t26m98haqai3sd21mooke7', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:36:44', '2026-02-08 05:36:44', NULL),
(19, 3, 'admin', 'oghvabcspeg6f3hmvhohd6ahbf', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:37:47', '2026-02-08 05:37:47', NULL),
(20, 3, 'admin', 'p33rkm3o85b68n6mjtpj6ladpb', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:41:09', '2026-02-08 05:41:09', NULL),
(21, 3, 'admin', 'k43pvri9v8gghf7m16sj6fboah', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 05:42:35', '2026-02-08 05:42:35', NULL),
(22, 3, 'admin', '4esgef1tov4o1hrrnsjo5hv1g0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 05:46:17', '2026-02-08 05:46:17', NULL),
(23, 3, 'admin', 'dpeotdvuvvqtjsuiga962n4kdp', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 09:41:22', '2026-02-08 09:41:22', NULL),
(24, 3, 'admin', 'utgp1p4vhhqd54e158fc39f7io', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:44:55', '2026-02-08 09:44:55', NULL),
(25, 3, 'admin', 'hfps2gd7sragl6jugg2djsje1s', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 09:47:11', '2026-02-08 09:47:11', NULL),
(26, 3, 'admin', '6afre30p8rfes47fftblrt8mkl', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-08 11:28:30', '2026-02-08 11:28:30', NULL),
(27, 3, 'admin', 'a394lgr64hhljukqch3sjec2bs', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 13:51:54', '2026-02-08 13:51:54', NULL),
(28, 3, 'admin', '9hqqtpalrmsnfec13nuqv3r2r1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 13:59:14', '2026-02-08 13:59:14', NULL),
(29, 3, 'admin', 'luhfe3rdnendjfpv9d389t1otu', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 14:00:01', '2026-02-08 14:00:01', NULL),
(30, 3, 'admin', 'g4ttik20hrm0s533p1qbq6nq0p', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-08 14:06:36', '2026-02-08 14:06:36', NULL),
(31, 3, 'admin', '1bkc6ibh0jfkmoaph41s6sucl8', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 00:33:03', '2026-02-09 00:33:03', NULL),
(32, 3, 'admin', 'dulekrpnr2g7fj19fgm0gl581o', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 01:55:30', '2026-02-09 01:55:30', NULL),
(33, 3, 'admin', 'cvum9gip0ampe7fi350g0bal9g', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 02:26:27', '2026-02-09 02:26:27', NULL),
(34, 3, 'admin', 'h11kakc7115fa3kpo4l5rc5r48', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-09 05:03:32', '2026-02-09 05:03:32', NULL),
(35, 3, 'admin', '4fbo31rtt42c800lbdervhjiv6', '192.168.0.108', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Mobile Safari/537.36', '2026-02-09 07:30:47', '2026-02-09 07:30:47', NULL),
(36, 3, 'admin', 'nvbfagu6muqetfsgb27iar7t82', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 08:34:42', '2026-02-09 08:34:42', NULL),
(37, 3, 'admin', '81firfck6j6vhv1ih0j275lt6c', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-10 12:45:59', '2026-02-10 12:45:59', NULL),
(38, 3, 'admin', '2t6ense846kejgk0rl8lktp81r', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 00:58:03', '2026-02-11 00:58:03', NULL),
(39, 3, 'admin', 'hl5krcice1bttc1pg715iq28u8', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 00:58:50', '2026-02-11 00:58:50', NULL),
(40, 3, 'admin', '16q3d79nonag9i29kei9fh3jph', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-11 03:08:14', '2026-02-11 03:08:14', NULL),
(41, 3, 'admin', 'll2fc6lc4u6ppmc2q2am47p1pf', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-11 05:59:01', '2026-02-11 05:59:01', NULL),
(42, 3, 'admin', 'eppe8givqvmobuvivq4jnufm5o', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-11 06:11:14', '2026-02-11 06:11:14', NULL),
(43, 3, 'admin', '85rhiqgjtdiqdlb5edca4lvgc5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-12 01:16:20', '2026-02-12 01:16:20', NULL),
(44, 3, 'admin', 'k41dtrr9p43r8qiukfmh7pddup', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-17 06:41:30', '2026-02-17 06:41:30', NULL),
(45, 3, 'admin', 'fuc9pq22ttmc17ulpr1uhrk2pn', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-20 06:40:08', '2026-02-20 06:40:08', NULL),
(46, 3, 'admin', '15j2ja3hvi1v4vn463puc056eh', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-20 06:58:28', '2026-02-20 06:58:28', NULL),
(47, 3, 'admin', 'fp63so1rg0aqd6ji9u0i2q05qr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-20 07:30:03', '2026-02-20 07:30:03', NULL),
(48, 3, 'admin', '5812hcc98qg9pcglthc603u06m', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 05:25:51', '2026-02-21 05:25:51', NULL),
(49, 3, 'admin', '2sf6glghg4ieoipbtkg0d3rtca', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 06:16:58', '2026-02-21 06:16:58', NULL),
(50, 3, 'admin', 'ast0rg8qfr4lcnl3vlstejo8s7', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 08:00:49', '2026-02-21 08:00:49', NULL),
(51, 3, 'admin', 'urjm0flavhtrpk1usc0onvtvga', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-21 08:02:30', '2026-02-21 08:02:30', NULL),
(52, 3, 'admin', '9u1k57bpit26l7s24mjc4cisdu', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 07:40:22', '2026-02-22 07:40:22', NULL),
(53, 3, 'admin', 'ourrv2ek26hl0nmo8ad9n9694j', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 07:55:32', '2026-02-22 07:55:32', NULL),
(54, 3, 'admin', '5vbtcj94klbf9ehgg0e8f8djl2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-22 08:02:15', '2026-02-22 08:02:15', NULL),
(55, 3, 'admin', 'jjmmp9usc81110181v2ri3n673', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-22 09:26:26', '2026-02-22 09:26:26', NULL),
(56, 3, 'admin', 'fj9afjvjt6030gjoogvb1stkn8', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:24:14', '2026-02-24 13:24:14', NULL),
(57, 3, 'admin', '4p073ctitntu1c3o079v4ckktj', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:43:43', '2026-02-24 13:43:43', NULL),
(58, 3, 'admin', 'k0dos0gfef721j2j71su9rq6t2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:44:37', '2026-02-24 13:44:37', NULL),
(59, 3, 'admin', '53a559mlh2a0hu68ivs9qit17i', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:50:05', '2026-02-24 13:50:05', NULL),
(60, 3, 'admin', 'pj1rdcip429tb0gccfj9vhn434', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:52:23', '2026-02-24 13:52:23', NULL),
(61, 3, 'admin', 'aiorplnh4gufjs9ce3fjpe0m2c', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:56:27', '2026-02-24 13:56:27', NULL),
(62, 3, 'admin', 'bpt015lk0v348ikg6ghkr23dhb', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 13:56:48', '2026-02-24 13:56:48', NULL),
(63, 3, 'admin', 'fmj8j4m5niv61lk5a31drk8pav', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:02:44', '2026-02-24 14:02:44', NULL),
(64, 3, 'admin', 'raocsh4oquqpdpcs7o3df3fgjd', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:05:38', '2026-02-24 14:05:38', NULL),
(65, 3, 'admin', '93luast8ld54d13d4qalgmpdpq', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:08:25', '2026-02-24 14:08:25', NULL),
(66, 3, 'admin', '3ho5q61ad4i746k495jb10hqd2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:09:11', '2026-02-24 14:09:11', NULL),
(67, 3, 'admin', 'v527paccktm2uc1jr3930qa59n', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:12:36', '2026-02-24 14:12:36', NULL),
(68, 3, 'admin', '5e5ch7al4fd3m68rog30vhppc7', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:15:57', '2026-02-24 14:15:57', NULL),
(69, 3, 'admin', 'h5vdock0bdjhsie9j22uadpiof', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:16:33', '2026-02-24 14:16:33', NULL),
(70, 3, 'admin', 'mk9enlprdrqpgcfh1l5o9fa7ka', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', '2026-02-24 14:17:05', '2026-02-24 14:17:05', NULL),
(71, 3, 'admin', '43sm54t8b9p35hraoreltp7hmc', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-02-26 01:45:24', '2026-02-26 01:45:24', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_group` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `description`, `updated_at`, `updated_by`) VALUES
(28, 'security_login_attempts', '3', 'security', NULL, '2026-02-07 06:52:42', 2),
(29, 'security_lockout_time', '2', 'security', NULL, '2026-02-07 06:52:42', 2),
(30, 'security_password_min_length', '8', 'security', NULL, '2026-02-07 06:52:42', 2),
(31, 'security_password_require_uppercase', '1', 'security', NULL, '2026-02-07 06:52:42', 2),
(32, 'security_password_require_lowercase', '1', 'security', NULL, '2026-02-07 06:52:42', 2),
(33, 'security_password_require_numbers', '1', 'security', NULL, '2026-02-07 06:52:42', 2),
(34, 'security_password_require_special', '1', 'security', NULL, '2026-02-07 06:52:42', 2),
(35, 'security_session_timeout', '6', 'security', NULL, '2026-02-07 06:52:42', 2),
(36, 'security_force_https', '0', 'security', NULL, '2026-02-07 06:52:42', 2),
(37, 'security_two_factor_enabled', '0', 'security', NULL, '2026-02-07 06:52:42', 2),
(58, 'app_site_title', 'Bench OJT Journey', 'app', NULL, '2026-02-09 01:57:45', 3),
(59, 'app_site_description', 'On-the-Job Training Management System', 'app', NULL, '2026-02-09 01:57:45', 3),
(60, 'app_timezone', 'Asia/Manila', 'app', NULL, '2026-02-09 01:57:45', 3),
(61, 'app_date_format', 'Y-m-d', 'app', NULL, '2026-02-09 01:57:45', 3),
(62, 'app_time_format', '12h', 'app', NULL, '2026-02-09 01:57:45', 3);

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
(123, 'vcv', 'jsdj', 'completed', 'medium', 57, 'student', 3, NULL, '2026-02-13', 0.00, 16.00, 100, '', NULL, NULL, '2026-02-12 01:28:25', '2026-02-12 02:19:17', '2026-02-12 02:19:17', '2026-02-12 01:36:53', 'accepted', '', 0);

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
-- Error reading structure for table bench_ojt_journey.task_activity_log: #1932 - Table &#039;bench_ojt_journey.task_activity_log&#039; doesn&#039;t exist in engine
-- Error reading data for table bench_ojt_journey.task_activity_log: #1064 - You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near &#039;FROM `bench_ojt_journey`.`task_activity_log`&#039; at line 1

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
(57, 'benjoy d. Lipang', 'lipangbenjoy41@gmail.com', '$2y$10$xvqJ.txejobEo3i7U2QkZuxToheuIflDgXnDOusIEQEj.romSCbZS', 'student', 'obx software solutions', 'web developer', 'sir jules', '2026-01-26', '2026-05-08', '2026-02-11 06:07:42', '2026-02-18 00:33:17', '09356790848', 'iecs-camiguin polytechnic state college', '22-0692', '', 'uploads/profile_pictures/profile_57_1771374797.png', 'light', 'en', 'Asia/Manila', 600),
(58, 'ben tension', 'jhon@gmail.com', '$2y$10$GyPicfNaabE9foJ5zL4a/OQQu/oT.ZgjdIiktXXPanOyqqxedxPXS', 'student', NULL, NULL, NULL, NULL, NULL, '2026-02-20 10:37:20', '2026-02-20 10:37:20', NULL, NULL, NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 230),
(59, 'lipang ben', 'ben10@gmail.com---dfk', '$2y$10$gRIsqUc/7Jmptbu6moCm.eSbwfpvaeEHGDkZV9eNh3VqhtAczNTwa', 'student', 'jxcvjdfg', 'xcvkldfg', 'xfjdfgk', '2026-12-02', '2026-12-02', '2026-02-20 10:56:35', '2026-02-20 11:00:25', '0935678329823', 'asdjsdf', 'ksdfjsgjsf', '🫣🫣🫣🫣🫣🫣🫣', NULL, 'light', 'en', 'Asia/Manila', 120);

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
(38, 57, 'benjoy d. Lipang', 'lipangbenjoy41@gmail.com', 'lipangbenjoy123@11', '2026-02-11 06:07:42', '2026-02-11 06:07:42'),
(39, 58, 'ben tension', 'jhon@gmail.com', 'jhon123', '2026-02-20 10:37:20', '2026-02-20 10:37:20'),
(40, 59, 'lipang ben', 'ben10@gmail.com', 'ben10A11', '2026-02-20 10:56:35', '2026-02-20 10:56:35');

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
(17, 'ojt eccomerce', 'ccdf', '#63d04e', 'briefcase', 1, 3, '2026-02-09 03:06:45', '2026-02-09 03:07:27'),
(18, 'nnnf', 'ndc', '#6366f1', 'users', 1, 3, '2026-02-09 06:18:31', '2026-02-09 06:18:31');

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
  ADD KEY `idx_attendance_user_checkin` (`user_id`,`check_in`),
  ADD KEY `idx_attendance_user_date` (`user_id`,`check_in_date`),
  ADD KEY `idx_attendance_date` (`check_in_date`),
  ADD KEY `attendance_ibfk_2` (`ojt_entry_id`);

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
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_ip_address` (`ip_address`),
  ADD KEY `idx_created_at` (`created_at`);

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
  ADD KEY `idx_task_id` (`task_id`),
  ADD KEY `idx_approval_status` (`approval_status`),
  ADD KEY `fk_approved_by` (`approved_by`);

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
-- Indexes for table `security_events`
--
ALTER TABLE `security_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_type` (`event_type`),
  ADD KEY `idx_severity` (`severity`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `session_logs`
--
ALTER TABLE `session_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_last_activity` (`last_activity`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_setting_key` (`setting_key`),
  ADD KEY `idx_setting_group` (`setting_group`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=495;

--
-- AUTO_INCREMENT for table `admin_credentials`
--
ALTER TABLE `admin_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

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
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=118;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=194;

--
-- AUTO_INCREMENT for table `ojt_entries`
--
ALTER TABLE `ojt_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=197;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `saved_reports`
--
ALTER TABLE `saved_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `security_events`
--
ALTER TABLE `security_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=254;

--
-- AUTO_INCREMENT for table `session_logs`
--
ALTER TABLE `session_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `user_credentials`
--
ALTER TABLE `user_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `user_groups`
--
ALTER TABLE `user_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `user_group_members`
--
ALTER TABLE `user_group_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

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
  ADD CONSTRAINT `ojt_entries_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `ojt_entries_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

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
