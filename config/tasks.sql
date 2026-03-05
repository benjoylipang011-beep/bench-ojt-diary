-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 01, 2026 at 09:40 AM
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
  `due_date` date DEFAULT NULL,
  `estimated_hours` decimal(5,2) DEFAULT 0.00,
  `actual_hours` decimal(5,2) DEFAULT 0.00,
  `progress` tinyint(3) DEFAULT 0 COMMENT '0-100 percentage',
  `tags` varchar(255) DEFAULT NULL COMMENT 'comma separated tags',
  `attachments` text DEFAULT NULL COMMENT 'JSON array of file paths',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `title`, `description`, `status`, `priority`, `assignee_id`, `assignee_type`, `assigned_by`, `due_date`, `estimated_hours`, `actual_hours`, `progress`, `tags`, `attachments`, `created_at`, `updated_at`, `completed_at`) VALUES
(1, 'jsdkik', 'odxisd', 'pending', 'urgent', 5, 'student', 2, '0000-00-00', 100.00, 0.00, 0, 'ososd', NULL, '2026-02-01 08:18:02', '2026-02-01 08:18:02', NULL),
(2, 'jsdkik', 'odxisd', 'pending', 'urgent', 26, 'student', 2, '0000-00-00', 100.00, 0.00, 0, 'ososd', NULL, '2026-02-01 08:18:02', '2026-02-01 08:18:02', NULL),
(3, 'hah', 'uasu', 'pending', 'high', 27, 'student', 2, '0000-00-00', 100.00, 0.00, 0, '9sd9i', NULL, '2026-02-01 08:19:55', '2026-02-01 08:19:55', NULL),
(4, 'js', 'si', 'pending', 'high', 26, 'student', 2, '0000-00-00', 85.00, 0.00, 0, 'sdskdf', NULL, '2026-02-01 08:27:28', '2026-02-01 08:27:28', NULL),
(5, 'jfjsdfj', 'hashdd', 'pending', 'urgent', 27, 'student', 2, '0000-00-00', 98.00, 0.00, 0, 'kzsxsjsc', NULL, '2026-02-01 08:29:51', '2026-02-01 08:29:51', NULL),
(6, 'jfjsdfj', 'hashdd', 'pending', 'urgent', 5, 'student', 2, '0000-00-00', 98.00, 0.00, 0, 'kzsxsjsc', NULL, '2026-02-01 08:29:51', '2026-02-01 08:29:51', NULL),
(7, 'jfjsdfj', 'hashdd', 'pending', 'urgent', 26, 'student', 2, '0000-00-00', 98.00, 0.00, 0, 'kzsxsjsc', NULL, '2026-02-01 08:29:51', '2026-02-01 08:29:51', NULL);

--
-- Indexes for dumped tables
--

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
  ADD KEY `idx_created` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
