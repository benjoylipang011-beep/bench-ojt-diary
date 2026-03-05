-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 09, 2026 at 04:44 AM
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
(1, 'Super Admin', 'admin@bench.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'Super Administrator', 'light', 'en', 'Asia/Manila', 1, 1, '2026-02-08 05:36:44', '2026-02-08 05:36:02', '2026-02-08 05:36:44'),
(2, 'Bench Admin', 'benchadmin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'Regular Administrator', 'light', 'en', 'Asia/Manila', 0, 1, NULL, '2026-02-08 05:36:02', '2026-02-08 05:36:02'),
(3, 'benjoy d. Lipang', 'lipangbenjoy41@gmail.com', '$2y$10$1qYDsHY8InZQtMj6Vi2v8OSRLeAcrhFlSWvwNK.kmtuYi0uW0PPMy', '/uploads/profile_pictures/admin_3_1770604585.png', '09356790848', 'im future innovator', 'light', 'en', 'Asia/Manila', 0, 1, '2026-02-09 02:26:27', '2026-02-08 05:37:26', '2026-02-09 02:36:25');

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
(342, 3, 'backup_downloaded', 'Downloaded backup: backup_bench_ojt_journey_2026-02-09_11-10-21.sql', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 03:10:21');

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

INSERT INTO `attendance` (`id`, `user_id`, `ojt_entry_id`, `check_in`, `check_out`, `location_lat`, `location_lng`, `accuracy`, `status`, `notes`, `created_at`) VALUES
(14, 51, NULL, '2026-02-09 08:34:52', NULL, 8.45452363, 124.62307222, 96.00, 'present', NULL, '2026-02-09 00:34:52'),
(15, 53, NULL, '2026-02-09 11:02:09', NULL, 8.45455215, 124.62315260, 93.00, 'present', NULL, '2026-02-09 03:02:09');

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
(53, 'admin@bench.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-08 05:36:44'),
(55, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-08 05:37:47'),
(56, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-08 05:41:09'),
(58, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-08 05:42:35'),
(59, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 05:46:17'),
(60, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-08 09:41:22'),
(61, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 09:44:55'),
(62, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 09:47:11'),
(64, 'lipangbenjoy41@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0', 'admin', 1, '2026-02-08 11:28:30'),
(65, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 13:51:54'),
(66, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 13:59:14'),
(67, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 14:00:01'),
(69, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-08 14:06:36'),
(70, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-09 00:33:03'),
(72, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-09 01:55:30'),
(73, 'lipangbenjoy41@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'admin', 1, '2026-02-09 02:26:27');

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
(163, 52, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'bentol\'. Priority: Medium This is a group project with 4 members.', 0, '{\"task_id\":106,\"task_title\":\"bentol\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-10\",\"group_id\":15,\"group_name\":\"bentol\",\"is_group_project\":true}', '2026-02-08 13:52:20', NULL),
(165, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'bentol\'', 0, '{\"task_id\":105,\"task_title\":\"bentol\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\"}', '2026-02-08 13:52:32', NULL),
(168, 52, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'ks\'. Priority: Medium This is a group project with 4 members.', 0, '{\"task_id\":110,\"task_title\":\"ks\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-10\",\"group_id\":16,\"group_name\":\"ks\",\"is_group_project\":true}', '2026-02-08 13:53:14', NULL),
(170, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'ks\'', 0, '{\"task_id\":109,\"task_title\":\"ks\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-09\",\"priority\":\"medium\"}', '2026-02-09 00:22:09', NULL),
(171, 51, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'morning eccommerce\'. Priority: Medium', 1, '{\"task_id\":112,\"task_title\":\"morning eccommerce\",\"due_date\":\"2026-02-16\",\"priority\":\"medium\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-11\",\"group_id\":null,\"group_name\":\"\",\"is_group_project\":false}', '2026-02-09 00:34:33', '2026-02-09 00:35:40'),
(172, NULL, 3, 'task_updated', 'Task Accepted', 'Student iniea lipang (ine@gmail.com) has accepted the task: \'morning eccommerce\'', 0, '{\"task_id\":112,\"task_title\":\"morning eccommerce\",\"student_id\":51,\"student_name\":\"iniea lipang\",\"student_email\":\"ine@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-16\",\"priority\":\"medium\"}', '2026-02-09 00:35:40', NULL),
(173, 51, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'having good day\'. Priority: High', 0, '{\"task_id\":113,\"task_title\":\"having good day\",\"due_date\":\"2026-02-10\",\"priority\":\"high\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-11\",\"group_id\":null,\"group_name\":\"\",\"is_group_project\":false}', '2026-02-09 00:41:27', NULL),
(174, 53, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'ojt eccomerce\'. Priority: High This is a group project with 3 members.', 1, '{\"task_id\":114,\"task_title\":\"ojt eccomerce\",\"due_date\":\"2026-02-10\",\"priority\":\"high\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-11\",\"group_id\":17,\"group_name\":\"ojt eccomerce\",\"is_group_project\":true}', '2026-02-09 03:06:45', '2026-02-09 03:07:48'),
(175, 51, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'ojt eccomerce\'. Priority: High This is a group project with 3 members.', 0, '{\"task_id\":115,\"task_title\":\"ojt eccomerce\",\"due_date\":\"2026-02-10\",\"priority\":\"high\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-11\",\"group_id\":17,\"group_name\":\"ojt eccomerce\",\"is_group_project\":true}', '2026-02-09 03:06:45', NULL),
(176, 52, NULL, 'task_assigned', 'New Task Assigned', 'You have been assigned a new task: \'ojt eccomerce\'. Priority: High This is a group project with 3 members.', 0, '{\"task_id\":116,\"task_title\":\"ojt eccomerce\",\"due_date\":\"2026-02-10\",\"priority\":\"high\",\"assigned_by\":\"benjoy d. Lipang\",\"acceptance_required\":true,\"acceptance_deadline\":\"2026-02-11\",\"group_id\":17,\"group_name\":\"ojt eccomerce\",\"is_group_project\":true}', '2026-02-09 03:06:45', NULL),
(177, NULL, 3, 'task_updated', 'Task Accepted', 'Student Ben joy D. Lipang (lipangbenjoy41@gmail.com) has accepted the task: \'ojt eccomerce\'', 0, '{\"task_id\":114,\"task_title\":\"ojt eccomerce\",\"student_id\":53,\"student_name\":\"Ben joy D. Lipang\",\"student_email\":\"lipangbenjoy41@gmail.com\",\"action\":\"accept\",\"note\":\"\",\"due_date\":\"2026-02-10\",\"priority\":\"high\"}', '2026-02-09 03:07:48', NULL);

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
(148, 51, NULL, 'sdk', 'kzcxk', '2026-02-08', 'pending', 12, 'jsdsj', 'kxs', NULL, NULL, '2026-02-08 05:40:53', '2026-02-08 05:40:53'),
(149, 51, NULL, 'login form', 'hashfdsh', '2026-02-08', 'completed', 16, 'kxzsk', 'kzxj', '69882305a8f0b_1770529541.png', '[\"69882305a8f0b_1770529541.png\",\"69882305aa516_1770529541.png\",\"69882305ac096_1770529541.png\"]', '2026-02-08 05:45:41', '2026-02-08 05:45:41'),
(150, 51, NULL, 'mocha koko baldo', 'jsj', '2026-08-02', 'completed', 18, NULL, NULL, NULL, NULL, '2026-02-08 09:48:10', '2026-02-08 09:48:10'),
(151, 51, NULL, 'ks login forom', 'hjdjsad', '2026-02-09', 'completed', 12, 'sir jules', 'plain php html css js', '69892ad65336f_1770597078.png', '[\"69892ad65336f_1770597078.png\",\"69892ad6544ea_1770597078.png\",\"69892ad6548d2_1770597078.png\"]', '2026-02-09 00:31:18', '2026-02-09 00:31:18'),
(152, 53, 114, 'ojt diary login form', 'make ojt loguin form using hmtl css with nice responsive design', '2026-02-09', 'completed', 16, 'sir jules', 'plain php', '69894fc9ef85f_1770606537.png', '[\"69894fc9ef85f_1770606537.png\",\"69894fc9f067a_1770606537.png\",\"69894fc9f0aa6_1770606537.png\"]', '2026-02-09 03:08:57', '2026-02-09 03:08:57');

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
(27, 'lipangbenjoy41@gmail.com', '144902', 'admin', '2026-02-09 09:46:08', 0, '2026-02-09 01:36:08');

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
(207, 'admin_login', 'low', 3, 'admin', '::1', 'Admin logged in: benjoy d. Lipang', NULL, '2026-02-09 02:26:27');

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
(33, 3, 'admin', 'cvum9gip0ampe7fi350g0bal9g', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-02-09 02:26:27', '2026-02-09 02:26:27', NULL);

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
(114, 'ojt eccomerce', 'jdjvjicvj', 'completed', 'high', 53, 'student', 3, NULL, '2026-02-10', 0.00, 16.00, 100, 'cjcj', NULL, NULL, '2026-02-09 03:06:45', '2026-02-09 03:08:57', '2026-02-09 03:08:57', '2026-02-09 03:07:48', 'accepted', '', 0),
(115, 'ojt eccomerce', 'jdjvjicvj', 'pending', 'high', 51, 'student', 3, NULL, '2026-02-10', 0.00, 0.00, 0, 'cjcj', NULL, NULL, '2026-02-09 03:06:45', '2026-02-09 03:06:45', NULL, NULL, 'pending', NULL, 0),
(116, 'ojt eccomerce', 'jdjvjicvj', 'pending', 'high', 52, 'student', 3, NULL, '2026-02-10', 0.00, 0.00, 0, 'cjcj', NULL, NULL, '2026-02-09 03:06:45', '2026-02-09 03:06:45', NULL, NULL, 'pending', NULL, 0);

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
(168, 114, 3, NULL, 'created', 'Task \'ojt eccomerce\' created and assigned to student (Group: ojt eccomerce)', NULL, NULL, '2026-02-09 03:06:45'),
(169, 115, 3, NULL, 'created', 'Task \'ojt eccomerce\' created and assigned to student (Group: ojt eccomerce)', NULL, NULL, '2026-02-09 03:06:45'),
(170, 116, 3, NULL, 'created', 'Task \'ojt eccomerce\' created and assigned to student (Group: ojt eccomerce)', NULL, NULL, '2026-02-09 03:06:45'),
(171, 114, NULL, 53, 'accept', 'Task accepted by student', NULL, NULL, '2026-02-09 03:07:48');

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
(51, 'iniea lipang', 'ine@gmail.com', '$2y$10$qAXtOFY.y04i7LmWu0kGeeuvrtzmV82MaT23TZ6q/YzBp8goAdv2m', 'student', 'obx software solutions', 'wev developer', 'jhon does', '2026-01-08', '2026-03-16', '2026-02-08 05:39:31', '2026-02-09 01:14:54', '093834834834', 'iecs - camiguin polytechnic State College', '21-3832', 'im fututre innovator', NULL, 'light', 'en', 'Asia/Manila', 120),
(52, 'josephine lipang', 'josephine@gmail.com', '$2y$10$Ir0ngRP6ekfffwxy1rGIlONXxetZADw.1lWhQv.LiXQ.QXHHY7A7q', 'student', NULL, NULL, NULL, NULL, NULL, '2026-02-08 11:28:05', '2026-02-08 11:28:05', NULL, NULL, NULL, NULL, NULL, 'light', 'en', 'Asia/Manila', 120),
(53, 'Ben joy D. Lipang', 'lipangbenjoy41@gmail.com', '$2y$10$lAYXHGtICLHqzsqCV77at.z4oyg8eLvO73soXJIquTv90eLvvErvy', 'student', 'obx software solution technology', 'web developer', 'sir jules', '2027-01-26', '2026-06-20', '2026-02-09 02:37:40', '2026-02-09 02:40:37', '09356790848', 'iecs - camiguin polytechnic State College', '22-0692', 'hai im future innovator im a boy that love in programming and drawing and want new grap skill', NULL, 'light', 'en', 'Asia/Manila', 600);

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
(32, 51, 'iniea lipang', 'ine@gmail.com', 'sjdjsj23722', '2026-02-08 05:39:31', '2026-02-08 05:39:31'),
(33, 52, 'josephine lipang', 'josephine@gmail.com', 'lipang123', '2026-02-08 11:28:05', '2026-02-08 11:28:05'),
(34, 53, 'Ben joy D. Lipang', 'lipangbenjoy41@gmail.com', 'lipangbenjoy123@11', '2026-02-09 02:37:40', '2026-02-09 02:37:40');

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
(17, 'ojt eccomerce', 'ccdf', '#63d04e', 'briefcase', 1, 3, '2026-02-09 03:06:45', '2026-02-09 03:07:27');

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
(32, 17, 53, 3, '2026-02-09 03:06:45'),
(33, 17, 51, 3, '2026-02-09 03:06:45'),
(34, 17, 52, 3, '2026-02-09 03:06:45');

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `admin_activity_log`
--
ALTER TABLE `admin_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=343;

--
-- AUTO_INCREMENT for table `admin_credentials`
--
ALTER TABLE `admin_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=178;

--
-- AUTO_INCREMENT for table `ojt_entries`
--
ALTER TABLE `ojt_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=153;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `saved_reports`
--
ALTER TABLE `saved_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `security_events`
--
ALTER TABLE `security_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=208;

--
-- AUTO_INCREMENT for table `session_logs`
--
ALTER TABLE `session_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT for table `task_activity_log`
--
ALTER TABLE `task_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=172;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `user_credentials`
--
ALTER TABLE `user_credentials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `user_groups`
--
ALTER TABLE `user_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `user_group_members`
--
ALTER TABLE `user_group_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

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
