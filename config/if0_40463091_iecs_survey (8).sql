-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql100.infinityfree.com
-- Generation Time: Jan 30, 2026 at 03:51 AM
-- Server version: 11.4.9-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_40463091_iecs_survey`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `position_department` varchar(255) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'uploads/admin_avatars/default.png',
  `status` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `last_name`, `email`, `password`, `role`, `position_department`, `profile_picture`, `status`, `created_at`) VALUES
(16, 'admin', 'Lipang', 'admin@cpsc.edu.ph', '$2y$10$aB5GjrJ.dzjyLRy3PLTld.gYDqQJxQekVl.WTNpNEgJAQasATiPE2', 'Admin', '', 'uploads/admin_avatars/admin_16_1763263275.png', 'Active', '2025-07-19 23:51:22'),
(40, 'benjoy', 'lipang', 'lipangbenjoy41@gmail.com', '$2y$10$/bMGR6PNIf92YG.iDacaguAtxEXlZLP6pUBfvQgHo/l0O2xnPafeq', 'Admin', 'dean', 'uploads/admin_avatars/default.png', 'Active', '2025-12-03 10:58:14');

-- --------------------------------------------------------

--
-- Table structure for table `alumni`
--

CREATE TABLE `alumni` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `Student_ID` varchar(50) DEFAULT NULL,
  `first_name` text NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL COMMENT 'Middle name of the alumni',
  `last_name` text NOT NULL,
  `age` int(11) NOT NULL,
  `gender` varchar(10) NOT NULL,
  `email` text NOT NULL,
  `phone` text DEFAULT NULL,
  `address` text NOT NULL,
  `course` text NOT NULL,
  `batch_year` int(11) DEFAULT NULL
) ;

--
-- Dumping data for table `alumni`
--

INSERT INTO `alumni` (`id`, `user_id`, `Student_ID`, `first_name`, `middle_name`, `last_name`, `age`, `gender`, `email`, `phone`, `address`, `course`, `batch_year`, `created_at`, `survey_completed`) VALUES
(1100, 118, '2020-12347', 'Jose', 'Reyes', 'Garcia', 23, 'Male', 'jose.garcia@email.com', '+63 918 345 6789', '456 Rizal Ave, Quezon City, Metro Manila', 'Bachelor of Science in Information Technology', 2024, '2025-11-14 16:04:38', 1),
(1144, 141, '2023-58394', 'Jane', 'Marie', 'Smith', 23, 'Female', 'jane.smith@email.com', '+63 987 654 3210', 'Another Sample Address, City, Province', 'Bachelor of Science in Computer Science', 2023, '2025-11-16 08:18:10', 1),
(1147, 134, '2007-20003', 'Benjamin', 'Pascual', 'Gutierrez', 37, 'Male', 'benjamin.gutierrez@email.com', '+63 938 345 6789', '789 MacArthur Hwy, Angeles, Pampanga', 'Bachelor of Science in Computer Science', 2007, '2025-11-16 08:18:10', 1),
(1149, 140, '2007-20005', 'Emmanuel', 'Cortez', 'Valdez', 37, 'Male', 'emmanuel.valdez@email.com', '+63 940 567 8901', '654 J.P. Rizal St, Davao City, Davao del Sur', 'Bachelor of Science in Computer Science', 2007, '2025-11-16 08:18:10', 1),
(1177, 135, '22-0002', 'benjoy', 'denqueshesh', 'lipang', 22, 'Male', 'lipangbenjoy2@gmail.com', '0935634636378', 'yumbing mambajao Camiguin', 'Bachelor of Science in Information Technology', 2026, '2025-11-18 07:59:19', 1),
(1178, 122, '22-0001', 'benjamine', 'sabacajanseshsh', 'lipang', 45, 'Male', 'benjamin@gmail.com', '0937474477', 'yumbing mambajao Camiguin', 'Bachelor of Science in Computer Science', 2003, '2025-11-18 08:00:14', 1),
(1185, 129, '2021-0296', 'Rhea Mae', 'Bunglay', 'Repolidon', 23, 'Female', 'rheamaearepolidon10@gmail.com', '09066020049', 'Mabini st. Mambajao camiguin   ', 'Bachelor of Science in Information Technology', 2025, '2025-11-19 06:47:35', 1),
(1186, 128, ' 2021-0272', 'Carmel Joy', 'Mindoro', 'Gamo', 23, 'Female', 'carmeljoygamo03@gmail.com', '09358567168', 'Quiboro, Mambajao, Camiguin ', 'Bachelor of Science in Information Technology', 2025, '2025-11-19 06:47:35', 1),
(1187, 127, '2021-0271', 'Jamaica JeanMindoro', 'Mindoro', 'Salaosao', 23, 'Female', 'jamaicasalaosao@gmail.com', '09754839701', 'Quiboro, Mambajao, Camiguin ', 'Bachelor of Science in Information Technology', 2025, '2025-11-19 06:47:35', 1),
(1188, 126, '2021-0301', 'Ma. Genda', 'Abucayon', 'Veloso', 23, 'Female', 'velosogenda816@gmail.com', '09153861724', 'Poblacion, Catarman, Camiguin', 'Bachelor of Science in Information Technology', 2025, '2025-11-19 06:47:35', 1),
(1189, 131, '2021-0302', 'Nikki Ann ', 'Duran', 'Cervantes', 23, 'Female', 'cervantesnikkiann0@gmail.com', '09165664633', 'Mainit, Catarman, Camiguin', 'Bachelor of Science in Information Technology', 2025, '2025-11-19 06:47:35', 1),
(1190, 130, '2021-0304', 'mary grace', 'mejoc', 'dagondon', 23, 'Female', 'marygracedagondon07@gmail.com', '09061655360', 'Tagdo, Mambajao, Camiguin', 'Bachelor of Science in Information Technology', 2025, '2025-11-19 06:47:35', 1),
(1192, 132, '22-6638', 'barbara melicent', 'Silvano', 'Abregana', 22, 'Female', 'barbaramelicent@gmail.com', '0282878278', 'Catibac, Catarman, Camiguin', 'Bachelor of Science in Information Technology', 2026, '2025-11-19 07:19:23', 1),
(1195, 133, '22-0708', 'Donabelle', 'Sumanga', 'Rangel', 22, 'Female', 'donabellerangel@gmail.com', '09352962944', 'Naasag, Mambajao, Camiguin', 'Bachelor of Science in Information Technology', 2026, '2025-11-19 07:25:12', 1),
(1217, 175, '2022-12345', 'Sarah', 'Grace', 'Johnson', 23, 'Female', 'sarah.johnson@email.com', '+63 912 345 6789', 'Sample Address, City, Province', 'Bachelor of Science in Electronic and Communication Engineer', 2025, '2025-11-24 10:17:12', 1),
(1219, 167, '21-0100', 'Ubaidah', 'Estrada', 'Toma', 23, 'Male', 'idontknow@gmail.com', NULL, 'Poblacion, Sagay, Camiguin', 'Bachelor of Science in Electronic and Communication Engineer', 2025, '2025-11-24 10:38:52', 1),
(1220, 169, '21-0297', 'Jannah', 'R', 'Magdalesay', 24, 'Female', 'magdalesjannah@gmail.com', '09639398851', 'Timogsay', 'Bachelor of Science in Information Technology', 2026, '2025-11-25 01:32:52', 1),
(1221, 168, '21-0278', 'Rey Ann', 'Opeña', 'Gantalao', 23, 'Female', 'gantalaoreyann0120@gmail.com', '09658658444', 'Tagdo, Mambajao, Camiguin ', 'Bachelor of Science in Information Technology', 2020, '2025-11-25 01:34:41', 1),
(1224, 182, '2020-12348', 'Ana', 'Lopez', 'Martinez', 20, 'Female', 'ana.martinez@email.com', '+63 919 456 7890', '789 Bonifacio St, Makati, Metro Manila', 'Bachelor of Science in Information Technology', 2024, '2025-11-25 07:42:32', 1),
(1227, 172, '2020-12352', 'Isabel', 'Rodriguez', 'Gonzalesys', 20, 'Female', 'isabel.gonzales@email.com', '+63 923 890 1234', '147 Del Pilar St, Mandaluyong, Metro Manila', 'Bachelor of Science in Information Technology', 2024, '2025-11-25 07:42:32', 1),
(1231, 180, '2005-10003', 'Eduardo', 'Santiago', 'Rivera', 40, 'Male', 'eduardo.rivera@email.com', '+63 928 345 6789', '333 Marcos Highway, Pasig, Metro Manila', 'Bachelor of Science in Information Technology', 2005, '2025-11-25 07:42:32', 1),
(1234, 184, '2012-15002', 'Fernando', 'Magno', 'Cruz', 32, 'Male', 'fernando.cruz@email.com', '+63 932 789 0123', '777 España Blvd, Manila, Metro Manila', 'Bachelor of Science in Information Technology', 2012, '2025-11-25 07:42:32', 1),
(1235, 185, '2012-15003', 'Gabriela', 'Torres', 'Lopez', 31, 'Female', 'gabriela.lopez@email.com', '+63 933 890 1234', '888 Commonwealth Ave, Quezon City, Metro Manila', 'Bachelor of Science in Information Technology', 2012, '2025-11-25 07:42:32', 1),
(1237, 183, '2012-15005', 'Veronica', 'Aquino', 'Domingo', 31, 'Female', 'veronica.domingo@email.com', '+63 935 012 3456', '1010 C5 Road, Taguig, Metro Manila', 'Bachelor of Science in Information Technology', 2012, '2025-11-25 07:42:32', 1),
(1238, 206, '2022-0692', 'John', 'Smith', 'Doe', 22, 'Male', 'john.doe@email.com', '+63 912 345 6789', 'Sample Address, City, Province', 'Bachelor of Science in Computer Science', 2024, '2025-11-25 08:38:15', 1),
(1239, 187, '07-20001', 'Daniel', 'Cruz', 'Manalo', 37, 'Male', 'daniel.manalo@email.com', '+63 936 123 4567', '123 Laurel St, Makati, Metro Manila', 'Bachelor of Science in Computer Science', 2007, '2025-11-25 08:38:15', 1),
(1240, 210, '2007-20002', 'Angelica', 'Gomez', 'Valencia', 38, 'Female', 'angelica.valencia@email.com', '+63 937 234 5678', '456 Osmena Blvd, Cebu City, Cebu', 'Bachelor of Science in Computer Science', 2007, '2025-11-25 08:38:15', 1),
(1241, NULL, '2007-20004', 'Christina', 'Salazar', 'Romero', 38, 'Female', 'christina.romero@email.com', '+63 939 456 7890', '321 Araneta Ave, Quezon City, Metro Manila', 'Bachelor of Science in Computer Science', 2007, '2025-11-25 08:38:15', 0),
(1242, NULL, '2013-30001', 'Francis', 'Mercado', 'Aguilar', 32, 'Male', 'francis.aguilar@email.com', '+63 941 678 9012', '987 Bonifacio Dr, Iloilo City, Iloilo', 'Bachelor of Science in Computer Science', 2013, '2025-11-25 08:38:15', 0),
(1243, NULL, '2013-30002', 'Melissa', 'Olivares', 'Soriano', 31, 'Female', 'melissa.soriano@email.com', '+63 942 789 0123', '147 Legaspi St, Bacolod City, Negros Occidental', 'Bachelor of Science in Computer Science', 2013, '2025-11-25 08:38:15', 0),
(1244, NULL, '2013-30003', 'Gregory', 'Esguerra', 'Marquez', 32, 'Male', 'gregory.marquez@email.com', '+63 943 890 1234', '258 Zamora St, Baguio City, Benguet', 'Bachelor of Science in Computer Science', 2013, '2025-11-25 08:38:15', 0),
(1246, NULL, '2013-30005', 'Vincent', 'Francisco', 'Mendoza', 32, 'Male', 'vincent.mendoza@email.com', '+63 945 012 3456', '741 Burgos Ave, Tacloban City, Leyte', 'Bachelor of Science in Computer Science', 2013, '2025-11-25 08:38:15', 0),
(1247, NULL, '2021-40001', 'Natalie', 'Sebastian', 'Jimenez', 24, 'Female', 'natalie.jimenez@email.com', '+63 946 123 4567', '852 Katipunan Ave, Quezon City, Metro Manila', 'Bachelor of Science in Computer Science', 2021, '2025-11-25 08:38:15', 0),
(1248, NULL, '2021-40002', 'Lawrence', 'Almonte', 'Villarosa', 23, 'Male', 'lawrence.villarosa@email.com', '+63 947 234 5678', '963 Shaw Blvd, Mandaluyong, Metro Manila', 'Bachelor of Science in Computer Science', 2021, '2025-11-25 08:38:15', 0),
(1249, NULL, '2021-40003', 'Monica', 'Delgado', 'Serrano', 24, 'Female', 'monica.serrano@email.com', '+63 948 345 6789', '159 Lacson St, Bacolod City, Negros Occidental', 'Bachelor of Science in Computer Science', 2021, '2025-11-25 08:38:15', 0),
(1250, NULL, '2021-40004', 'Nicholas', 'Cabrera', 'Estrada', 23, 'Male', 'nicholas.estrada@email.com', '+63 949 456 7890', '753 P. Burgos St, Batangas City, Batangas', 'Bachelor of Science in Computer Science', 2021, '2025-11-25 08:38:15', 0),
(1251, 186, '2021-40005', 'Olivia', 'Miranda', 'Pineda', 24, 'Female', 'olivia.pineda@email.com', '+63 950 567 8901', '357 Roxas Blvd, Pasay, Metro Manila', 'Bachelor of Science in Computer Science', 2021, '2025-11-25 08:38:15', 1),
(1252, 170, '22-0667', 'Aljun Mar', 'Clavite', 'Cultura', 23, 'Male', 'aljunmar@gmail.com', '', 'Ambot Wala ko kibalo', 'Bachelor of Science in Information Technology', 2026, '2025-11-25 10:34:58', 1),
(1253, 171, '23-1207', 'Lymoel', 'Macomao', 'Molo', 20, 'Male', 'mololymoel@gmail.com', '09977852908', 'Yumbing', 'Bachelor of Science in Information Technology', 2026, '2025-11-26 01:18:52', 1),
(1255, 173, '16-0000', 'Liezel', 'Palaca', 'Lebarnes', 27, 'Male', 'lebarnesliezel14@gmail.com', '', 'Yumbing Mambajao camiguin', 'Bachelor of Science in Information Technology', 2019, '2025-11-27 00:15:01', 1),
(1256, 174, '22-0724', 'Mhay', 'Ponce', 'Yawing', 21, 'Female', 'idontknow@gmail.com', '', 'Kilon-ac Bonbon Sagay Camiguin', 'Bachelor of Science in Information Technology', 2026, '2025-11-27 13:03:58', 1),
(1257, 178, '2023-1234', 'Maria', 'Cruz', 'Santos', 24, 'Female', 'maria.santos@email.com', '+63 912 345 6789', 'Sample Address, City, Province', 'Bachelor of Science in Electrical Engineer', 2019, '2025-11-28 02:02:33', 1),
(1258, 177, '2019-80005', 'Felipe', 'Torres', 'Lopez', 25, 'Male', 'felipe.lopez@email.com', '+63 980 012 3456', '741 Bonifacio Dr, Angeles City, Pampanga', 'Bachelor of Science in Electrical Engineer', 2019, '2025-11-28 02:02:33', 1),
(1259, 179, '2006-2332', 'jane', 'doe', 'bunal', 23, 'Male', 'jane@gmail.com', '0947374374', 'yumbing mambajao camigin', 'Bachelor of Science in Electrical Engineer', 2014, '2025-11-28 02:36:44', 1),
(1261, 190, '22-0660', 'jomar', 'palaotog', 'calustre', 23, 'Male', 'jomar@gmail.com', '09348348384', 'Lawigan, Catarman, Camiguin', 'Bachelor of Science in Information Technology', 2026, '2025-11-29 09:48:35', 1),
(1262, 191, '22-3232', 'edcel', 'sheeran', 'dave', 23, 'Male', 'dave@gmail.com', '0934838438', 'yumbing mambajao Camiguin', 'Bachelor of Science in Information Technology', 2021, '2025-11-29 10:00:12', 1),
(1267, 196, '12-12323', 'kokoy', 'osdk', 'ine', 23, 'Male', 'kokoy@gmail.com', '0948348348', 'yumbing mambajao Camiguin', 'Bachelor of Science in Information Technology', 2023, '2025-11-29 11:26:37', 1),
(1269, 200, '09-28282', 'Dagohoy', 'Untwa', 'Dagol', 23, 'Male', 'dagiho@gmail.com', '09534346466464', 'Yumbing', 'Bachelor of Science in Information Technology', 2013, '2025-11-29 12:24:33', 1),
(1270, 201, '22-0637', 'Harold Nievo', '', 'Arat', 22, 'Male', 'aratharold@gmail.com', '', 'Mahinog Camiguin ', 'Bachelor of Science in Information Technology', 2027, '2025-11-29 12:55:54', 1),
(1273, 204, '01-2323', 'indo', 'asda', 'india', 23, 'Female', 'indi@gmail.com', '09348384384', 'yumbing mambajao Camiguin', 'Bachelor of Science in Information Technology', 2021, '2025-11-30 01:31:11', 1),
(1274, 205, '22-4882', 'Toni', 'Hsuh', 'Caktiong', 25, 'Female', 'toni@gmail.com', '9347347347575', 'Yumbing', 'Bachelor of Science in Electronic and Communication Engineer', 2026, '2025-12-01 01:57:18', 1),
(1277, 208, '1237-3723', 'Benjie', 'Banana', 'Ongoy', 28, 'Female', 'benjie@gmail.com', '0956434346644', 'Yumbing Mambajao Camiguin', 'Bachelor of Science in Electrical Engineer', 2023, '2025-12-03 06:47:37', 1),
(1278, 209, '2013-5343', 'jhon', 'banggot', 'velscez', 32, 'Male', 'jhon_velaxce@gmail.com', '0934734737437', 'yumbing mambajao camiguin', 'Bachelor of Science in Electrical Engineer', 2015, '2025-12-03 22:07:04', 1),
(1279, 211, '2009-3425', 'bonji', 'aguhay', 'agogo', 40, 'Male', 'agogo@gmail.com', '09347374734', 'yumbing mambajao camiguin', 'Bachelor of Science in Electrical Engineer', 2018, '2025-12-04 01:20:32', 1),
(1280, 212, '2012-3232', 'ronron', 'fredo', 'kilat', 34, 'Male', 'roni@gmail.com', '09347347374', 'yumbing mambajao camiguin', 'Bachelor of Science in Electrical Engineer', 2015, '2025-12-04 01:27:21', 1),
(1281, 213, '21-2211', 'ryan', 'tobermo', 'baklayo', 26, 'Male', 'ryan_termo45@gmail.com', '093478347374', 'yumbing mambajao camiguin', 'Bachelor of Science in Electronic and Communication Engineer', 2024, '2025-12-04 01:32:00', 1),
(1282, NULL, '20-1218', 'jhon lyod', 'montalaba', 'cruz', 28, 'Male', 'jhonlyodcruyz@gmail.com', '09356790843', 'yumbing mambajao Camiguin', 'Bachelor of Science in Computer Science', 2024, '2025-12-04 02:21:11', 0),
(1283, 214, '2021-3822', 'mary grace', 'manticajho', 'cagatin', 21, 'Male', 'cagatin@gmail.com', '0934834834823', 'Yumbing Mambajao Camiguin', 'Bachelor of Science in Computer Science', 2024, '2025-12-04 02:23:04', 1),
(1285, 215, '2020-12345', 'kier', 'Smith', 'watashi', 22, 'Male', 'kier@gmail.com', '+63 912 345 6789', 'Sample Address, City, Province', 'Bachelor of Science in Information Technology', 2024, '2025-12-04 06:39:51', 1),
(1286, 216, '22-0685', 'M Jay', 'Rugay', 'Jurado', 22, 'Male', 'juradogwapo@gmail.com', '09128049035', 'Lawigan, Catarman, Camiguin', 'Bachelor of Science in Information Technology', 2026, '2025-12-04 09:24:54', 1),
(1287, NULL, '22-0680', 'Jay martthe', 'S.', 'Generol', 21, 'Male', 'jaymarthi@gmail.com', '0934644994', 'Poblacion mahinog camiguin ', 'Bachelor of Science in Information Technology', 2026, '2025-12-16 00:32:06', 0);

-- --------------------------------------------------------

--
-- Table structure for table `deleted_suggestions`
--

CREATE TABLE `deleted_suggestions` (
  `id` int(11) NOT NULL,
  `course` varchar(255) NOT NULL,
  `suggestion` text NOT NULL,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deleted_suggestions`
--

INSERT INTO `deleted_suggestions` (`id`, `course`, `suggestion`, `deleted_at`) VALUES
(1, 'Bachelor of Science in Information Technology', 'ambot lang uyy', '2025-12-01 10:23:10'),
(2, 'Bachelor of Science in Electrical Engineer', 'hakdog hsfhfh', '2025-12-01 10:45:30'),
(3, 'Bachelor of Science in Electrical Engineer', 'oasdo', '2025-12-01 10:45:33'),
(4, 'Bachelor of Science in Electrical Engineer', 'iajfjsfjsdj aha hahahah', '2025-12-01 10:45:35'),
(5, 'Bachelor of Science in Electrical Engineer', 'Jjs', '2025-12-01 10:45:38'),
(6, 'Bachelor of Science in Information Technology', 'skdfk', '2025-12-01 10:46:12'),
(7, 'Bachelor of Science in Electronic and Communication Engineer', 'Kzkzizkz', '2025-12-01 10:47:38'),
(8, 'Bachelor of Science in Electronic and Communication Engineer', 'ayuha ning kurso kay chada ni kulang inyu gmait dapat complete namo next generation', '2025-12-01 10:47:48'),
(9, 'Bachelor of Science in Electrical Engineer', 'baba ero daw ako', '2025-12-01 10:53:24'),
(10, 'Bachelor of Science in Computer Science', 'Kaka', '2025-12-01 10:54:24'),
(11, 'Bachelor of Science in Computer Science', 'Shehshsh uahha', '2025-12-01 10:54:38'),
(12, 'Bachelor of Science in Computer Science', 'i', '2025-12-01 10:54:44'),
(13, 'Bachelor of Science in Information Technology', 'hai brench lipang', '2025-12-01 10:58:25'),
(14, 'Bachelor of Science in Information Technology', 'More Improvents of Speaking Languages for communications', '2025-12-01 11:06:44'),
(15, 'Bachelor of Science in Information Technology', 'good evning', '2025-12-01 11:11:20'),
(16, 'Bachelor of Science in Information Technology', 'ayus na?', '2025-12-01 11:11:48'),
(17, 'Bachelor of Science in Computer Science', 'Palaotog ka joyy hahaja', '2025-12-01 12:16:27'),
(18, 'Bachelor of Science in Computer Science', '9sd', '2025-12-01 12:16:53'),
(19, 'Bachelor of Science in Information Technology', 'hai joy haha', '2025-12-01 22:39:26'),
(20, 'Bachelor of Science in Information Technology', 'olok nimojoy vsorr hhha', '2025-12-01 22:39:34'),
(21, 'Bachelor of Science in Information Technology', 'hatdog', '2025-12-01 22:39:49'),
(22, 'Bachelor of Science in Information Technology', 'mornig team spirit', '2025-12-02 03:04:11'),
(23, 'Bachelor of Science in Information Technology', 'igit', '2025-12-03 03:07:38'),
(24, 'Bachelor of Science in Computer Science', 'ofd', '2025-12-03 10:34:09'),
(25, 'Bachelor of Science in Information Technology', 'Zkkz', '2025-12-03 10:34:50'),
(26, 'Bachelor of Science in Information Technology', 'sdjsjd', '2025-12-03 10:36:01'),
(27, 'Bachelor of Science in Information Technology', 'Hahaha weeew', '2025-12-03 10:36:09'),
(28, 'Bachelor of Science in Information Technology', 'psdps', '2025-12-03 10:38:14'),
(29, 'Bachelor of Science in Information Technology', '.', '2025-12-03 10:41:51'),
(30, 'Bachelor of Science in Information Technology', 'Izisz', '2025-12-03 10:42:20'),
(31, 'Bachelor of Science in Information Technology', 'fuckin this course ihate this becuase so much time in coding', '2025-12-03 10:50:33'),
(32, 'Bachelor of Science in Information Technology', 'I suggest the school should minimizes asking for sensitive or personal information that is not directly needed for academic or career purposes. Ensuring data privacy and simplifying requirements can make the process more comfortable and secure for students and graduates.', '2025-12-03 20:14:59'),
(33, 'Bachelor of Science in Electrical Engineer', 'Hahahahah', '2025-12-03 21:42:43');

-- --------------------------------------------------------

--
-- Table structure for table `educational_background`
--

CREATE TABLE `educational_background` (
  `education_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `course` varchar(100) NOT NULL,
  `university_college_name` varchar(255) NOT NULL,
  `degree_obtained` varchar(50) NOT NULL,
  `specialization_major` varchar(255) DEFAULT NULL,
  `year_graduated` int(11) NOT NULL,
  `year_enrolled` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `educational_background`
--

INSERT INTO `educational_background` (`education_id`, `user_id`, `student_id`, `course`, `university_college_name`, `degree_obtained`, `specialization_major`, `year_graduated`, `year_enrolled`) VALUES
(94, 114, '2022-12345', 'Bachelor of Science in Electronic and Communication Engineer', 'Camiguin Polytechnic State College', 'bachelor', '2021', 2024, 2019),
(98, 118, '2020-12347', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '', 2026, 2022),
(100, 120, '22-2343', 'Bachelor of Science in Electronic and Communication Engineer', 'Camiguin Polytechnic State College', 'bachelor', '', 2027, 2022),
(101, 121, '2023-1234', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'diploma', '', 2019, 2014),
(102, 122, '22-0001', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', 'software engineer', 2007, 2003),
(103, 124, '2021-2323', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'diploma', '', 2006, 2003),
(104, 125, '18-0001', 'Bachelor of Science in Electronic and Communication Engineer', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', 'as', 2021, 2018),
(105, 126, '2021-0301', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'diploma', 'N/A', 2025, 2021),
(106, 127, '2021-0271', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'diploma', 'N/A', 2025, 2021),
(107, 128, ' 2021-0272', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', '', 2025, 2021),
(108, 129, '2021-0296', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', 'N/A', 2025, 2021),
(109, 130, '2021-0304', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'diploma', '', 2025, 2021),
(110, 131, '2021-0302', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'diploma', '', 2025, 2021),
(111, 132, '22-6638', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', '', 2026, 0),
(112, 133, '22-0708', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '', 2026, 0),
(113, 134, '2007-20003', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', 'xf', 2026, 2021),
(114, 135, '22-0002', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', 'software engineer', 2022, 2023),
(115, 136, '2013-30002', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '', 2021, 2013),
(116, 137, '2013-30003', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '', 2025, 2000),
(119, 140, '2007-20005', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'bachelor', 'sotfware', 2021, 2015),
(120, 141, '2023-58394', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'diploma', 'sofrw', 2023, 2012),
(123, 145, '2013-30001', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'associate', '', 2026, 2022),
(125, 147, '1237-3722', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'Associate Degree', 'software engineer', 2019, 2015),
(127, 157, '2013-30005', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'bachelor', 'software enginerer', 2023, 2019),
(131, 161, '2021-40001', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'diploma', '', 2023, 2018),
(132, 162, '2013-30004', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'associate', 'software engineer', 2023, 2019),
(133, 163, '2020-0125', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'diploma', '', 2023, 2019),
(136, 166, '1232-3212', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'Diploma', '', 2026, 2019),
(137, 167, '21-0100', 'Bachelor of Science in Electronic and Communication Engineer', 'Camiguin Polytechnic State College', 'diploma', 'Electronics engineering ', 2025, 2021),
(138, 168, '21-0278', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', '', 2026, 2026),
(139, 169, '21-0297', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', '', 2026, 2021),
(140, 170, '22-0667', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'certificate', '.', 2026, 2022),
(141, 171, '23-1207', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', '', 2026, 2022),
(142, 172, '2020-12352', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'diploma', '', 2023, 2019),
(143, 173, '16-0000', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '', 2019, 2015),
(144, 174, '22-0724', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', 'Unknown', 2020, 2011),
(146, 177, '2019-80005', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'Associate Degree', 'kxs', 2023, 2018),
(148, 178, '', '', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '', 2019, 2016),
(149, 179, '2006-2332', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', '2023', 2014, 2009),
(150, 180, '2005-10003', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', 'software engineer', 2012, 2007),
(152, 182, '2020-12348', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', 'sd', 2024, 2022),
(153, 183, '2012-15005', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', 'software engineer', 2012, 2007),
(154, 184, '2012-15002', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', 'skdskd', 2012, 2006),
(155, 185, '2012-15003', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', 'software engineer', 2012, 2020),
(156, 186, '2021-40005', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'associate', 'software engineer', 2021, 2015),
(157, 187, '07-20001', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'associate', 'software engineer', 2007, 2003),
(158, 188, '12-2112', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'diploma', 'software engineer', 2026, 2022),
(160, 190, '22-0660', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', 'software enginerer', 2026, 2021),
(161, 191, '22-3232', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'associate', 'software enginerer', 2021, 2022),
(166, 196, '12-12323', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', 'software engineer', 2023, 2015),
(167, 200, '09-28282', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Bachelor\'s Degree', 'software engineer', 2013, 2009),
(168, 201, '22-0637', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'bachelor', 'Programming', 2027, 2022),
(171, 204, '01-2323', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', 'software engineer', 2008, 2005),
(172, 205, '22-4882', 'Bachelor of Science in Electronic and Communication Engineer', 'Camiguin Polytechnic State College', 'bachelor', 'Sk', 2026, 2022),
(173, 206, '2022-0692', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'Diploma', 'software engineer', 2024, 2019),
(175, 208, '1237-3723', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'associate', 'software engineer', 2023, 2026),
(176, 209, '2013-5343', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'diploma', '', 2015, 2010),
(177, 210, '2007-20002', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'diploma', '', 2007, 2003),
(178, 211, '2023-3442', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'diploma', 'Electrical engineering ', 2018, 2012),
(179, 212, '2012-3232', 'Bachelor of Science in Electrical Engineer', 'Camiguin Polytechnic State College', 'associate', '', 2015, 2023),
(180, 213, '21-2211', 'Bachelor of Science in Electronic and Communication Engineer', 'Camiguin Polytechnic State College', 'Diploma', 'Electrical engineering', 2024, 2017),
(181, 214, '2021-3822', 'Bachelor of Science in Computer Science', 'Camiguin Polytechnic State College', 'Associate Degree', 'software engineer', 2024, 2021),
(182, 215, '2020-12345', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'Diploma', 'software engineer', 2024, 2019),
(183, 216, '22-0685', 'Bachelor of Science in Information Technology', 'Camiguin Polytechnic State College', 'diploma', '', 2026, 2022);

-- --------------------------------------------------------

--
-- Table structure for table `employment_info`
--

CREATE TABLE `employment_info` (
  `employment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `employment_status` varchar(50) NOT NULL,
  `job_title` varchar(255) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `work_location` varchar(50) DEFAULT NULL,
  `date_hired` date DEFAULT NULL,
  `job_search_duration` varchar(50) DEFAULT NULL,
  `job_relevance_to_course` varchar(50) DEFAULT NULL,
  `monthly_salary_range` varchar(50) DEFAULT NULL,
  `employment_type` varchar(50) DEFAULT NULL,
  `is_first_job` tinyint(1) DEFAULT NULL,
  `job_stay_reason` text DEFAULT NULL,
  `company_address` text DEFAULT NULL,
  `technical_skills_used` text DEFAULT NULL,
  `employment_proof` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employment_info`
--

INSERT INTO `employment_info` (`employment_id`, `user_id`, `employment_status`, `job_title`, `company_name`, `work_location`, `date_hired`, `job_search_duration`, `job_relevance_to_course`, `monthly_salary_range`, `employment_type`, `is_first_job`, `job_stay_reason`, `company_address`, `technical_skills_used`, `employment_proof`) VALUES
(86, 114, 'Employed', 'Software Developer', 'Private Agency - idfi', 'local-yumbing/mambajao', '2023-12-12', '2-3 months', 'Yes', '₱25,000 - ₱40,000', 'regular', 1, '0', 'jjj', 'iii', 'uploads/employment_proof/emp_proof_114_1763134508_69174c2cbd0ae.png'),
(90, 118, 'Self-employed', 'game employment', 'Business Owner - games online', 'abroad-yumbing/mambajao', '2022-12-20', '4-6 months', 'Yes', '₱40,000 - ₱60,000', 'regular', 1, '0', 'yumbing mambajao camiguin', '', 'uploads/employment_proof/emp_proof_118_1763294519_6919bd370aa72.png'),
(92, 120, 'employed', 'emc', 'Government Agency - cameclo', 'local-camiguin/mambajao', '2024-12-12', '2-3-months', 'yes', '100k-150k', 'regular', 1, '0', 'yumbing mambajao camiguin', 'j', NULL),
(93, 121, 'employed', 'ekectrucl', 'bustila/egov', 'local-yumbing/mambajao', '2023-12-12', '7-12-months', 'yes', '25k-40k', 'regular', 1, '0', 'yumbing mambajao camiguin', '', NULL),
(94, 122, 'Employed', 'Game Developer', 'Government Agency - camelco', 'abroad-buting/canada', '2006-12-12', '7-12 months', 'Yes', 'â‚±40,000 - â‚±60,000', 'Regular/Permanent', 1, '0', 'pandan/mambajao/camiguin', 'progrming', 'uploads/employment_proof/emp_proof_122_1763453887_691c2bbf1f922.png'),
(95, 124, 'employed', 'electrical wing man', 'Government Agency - camelco', 'local-mambajao/camiguin', '2009-12-12', '7-12-months', 'yes', '60k-100k', 'regular', 1, '0', 'pandan/mambajao/camiguin', 'sd', 'uploads/employment_proof/emp_proof_124_1763454526_691c2e3e79826.png'),
(96, 125, 'Employed', 'pulis', 'Government Agency - PNP', 'abroad-alaska/america', '2024-12-12', 'More than 1 year', 'No', '₱40,000 - ₱60,000', 'project-based', 0, '0', 'yumbing mambajao camiguin', '', 'uploads/employment_proof/emp_proof_125_1763455106_691c3082810f6.png'),
(97, 126, 'unemployed', 'None', 'None', 'not-applicable', '0000-00-00', 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', 1, '0', 'N/A', 'N/A', NULL),
(98, 127, 'unemployed', 'None', 'None', 'not-applicable', '0000-00-00', 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', 0, '0', '', '', NULL),
(99, 128, 'Unemployed', '', '', '', '0000-00-00', 'still-searching', 'Yes', 'prefer-not-to-say', 'N/A', 0, '0', '', '', NULL),
(100, 129, 'Employed', 'UI/UX Designer', 'BPO - ashash', 'not-applicable', '0000-00-00', 'still-searching', 'Yes', 'Below â‚±15,000', 'N/A', 0, '0', '', '', NULL),
(101, 130, 'unemployed', 'None', 'None', 'local-CAMIGUIN ', '2026-09-28', '2-3-months', '', '', '', 0, '0', '', '', NULL),
(102, 131, 'unemployed', 'None', 'None', 'not-applicable', '2025-08-19', 'not-applicable', 'no', 'below-15k', 'Unemployed', 1, '0', 'None', '', NULL),
(103, 132, 'Self-employed', 'Game Developer', 'Private Company - Melicent', 'local-mambajao/camiguin', '2025-11-19', '1 month or less', 'Yes', 'prefer-not-to-say', 'internship', 1, '0', '', '', 'uploads/employment_proof/emp_proof_132_1763537650_691d72f20a6f2.jpg'),
(104, 133, 'Unemployed', 'None', 'None', 'not-applicable', '2026-01-23', '4-6 months', 'Yes', 'prefer-not-to-say', 'regular', 1, '0', '', '', 'employment_proof/employment_proof_133_1763680189.png'),
(105, 134, 'Employed', 'skdsd', 'Private Agency - disdi', 'local-sdsdois', '2023-12-12', '7-12 months', 'No', 'â‚±25,000 - â‚±40,000', 'Regular/Permanent', 1, '0', 'yumbing mambajao camiguin', 'uasu', NULL),
(106, 135, 'Employed', 'Network Administrator', 'Jzjsjsjjzjsj', 'local-Yumbing/upoercogin', '2025-11-13', '7-12 months', 'Yes', 'â‚±40,000 - â‚±60,000', 'Nthing', 1, '0', 'Manila bulleting', '', NULL),
(107, 136, 'Employed', 'dfdfsds', 'Private Agency - cv', 'local-camiguin/mambajao', '2023-12-12', '1 month or less', 'No', 'â‚±40,000 - â‚±60,000', 'contractual', 1, '0', 'sdo', 'osdo', 'uploads/employment_proof/emp_proof_136_1763726398_6920543eb0925.png'),
(108, 137, 'Employed', 'registrar staff', 'Private Company - southwestern university', 'local-CEBU CITY', '2025-11-21', '2-3 months', 'Yes', 'â‚±15,000 - â‚±25,000', 'Regular/Permanent', 0, 'maraming bills bawal tamarin', 'CEBU CITY', 'Microsoft', 'employment_proof/employment_proof_137_1763736010.jpg'),
(111, 140, 'employed', 'tae', 'Government Agency - ita', 'local-camiguin/phillippines', '2023-12-12', '7-12-months', 'yes', '60k-100k', 'project-based', 0, '0', 'Yumbing', 'sdj', 'uploads/employment_proof/emp_proof_140_1763796645_692166a5a1b94.png'),
(112, 141, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(115, 145, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(117, 147, 'Employed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'No', 'â‚±15,000 - â‚±25,000', 'N/A', 0, '0', 'None', 'None', NULL),
(119, 157, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(123, 161, 'employed', 'iT support', 'Private Agency - Sebastian IT expert', 'local-Jsjs', '2025-11-12', '4-6-months', 'yes', '40k-60k', 'part-time', 1, '0', 'Yumbing', 'Mzms', 'uploads/employment_proof/emp_proof_161_1763950929_6923c151a8b02.jpeg'),
(124, 162, 'employed', 'Web Developer', 'Private Agency - Kzmz', 'local-camiguin/phillippines', '2025-11-06', '4-6-months', 'yes', '40k-60k', 'part-time', 1, '0', 'Yumbing', 'Mzmz', 'uploads/employment_proof/emp_proof_162_1763951207_6923c2676b3fd.png'),
(125, 163, 'employed', 'Web Developer', '', 'local-camiguin/phillippines', '2025-11-06', '4-6-months', 'yes', '40k-60k', 'project-based', 1, '0', 'Yumbing', 'Ozkz', 'uploads/employment_proof/emp_proof_163_1763951538_6923c3b2a4e09.png'),
(128, 166, 'Employed', 'Electric', 'BPO - Callcent', 'local-America/usa', '2025-11-14', '4-6 months', 'No', 'â‚±60,000 - â‚±100,000', 'Internship/OJT', 1, '0', 'Mama', 'Jzmz', 'uploads/employment_proof/emp_proof_166_1763969618_69240a52de5e8.jpg'),
(129, 167, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(130, 168, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(131, 169, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(132, 170, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(133, 171, 'Unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'No', 'prefer-not-to-say', 'N/A', 0, '0', 'None', 'None', NULL),
(134, 172, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(135, 173, 'Unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'No', 'prefer-not-to-say', 'N/A', 0, '0', 'None', 'None', NULL),
(136, 174, 'self-employed', 'Web Developer', 'Private Company - My own', 'local-Camiguin', '2023-08-28', '2-3-months', 'yes', 'prefer-not-to-say', 'regular', 1, '0', 'Inspired sa bossðŸ˜Œ', '', 'uploads/employment_proof/emp_proof_174_1764249585_69284ff1a3336.jpg'),
(137, 175, 'employed', 'robotics technician', 'Government Agency - ceplco', 'local-camanman-an /cagayan de oro', '2023-12-12', '7-12-months', 'yes', '60k-100k', 'regular', 0, '0', 'caman-man-an cagayan deo or', 'kask', 'uploads/employment_proof/emp_proof_175_1764292844_6928f8ec44170.png'),
(138, 177, 'Employed', 'Software Developer', 'Private Company - jsj', 'local-kaska', '2023-12-12', '1 month or less', 'Yes', 'â‚±60,000 - â‚±100,000', 'Contractual', 1, '0', 'lsdl', 'lsdls', 'uploads/employment_proof/emp_proof_177_1764295489_692903411a50d.png'),
(139, 178, 'Employed', 'boxing', 'Private Company - many pawiwe', 'local-sarangani gensan', '2022-12-12', '2-3 months', 'No', 'â‚±40,000 - â‚±60,000', 'Contractual', 0, '0', 'None', 'None', NULL),
(140, 179, 'Unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'No', 'prefer-not-to-say', 'N/A', 0, '0', 'None', 'None', NULL),
(141, 180, 'Employed', 'Web Developer', 'Private Agency - Ajnz', 'local-Jzjzjz', '2025-11-14', '2-3 months', 'Yes', 'â‚±60,000 - â‚±100,000', 'Project-based', 1, '0', 'Nnt', '', 'uploads/employment_proof/emp_proof_180_1764333228_692996ac5d58d.png'),
(143, 182, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(144, 183, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(145, 184, 'employed', 'Software Developer', '', '', '0000-00-00', '', '', '', '', 0, '0', '', '', 'uploads/employment_proof/emp_proof_184_1764339696_6929aff0e89d1.png'),
(146, 185, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(147, 186, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(148, 187, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(149, 188, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(151, 190, 'Employed', 'Software Developer', 'Private Company - ossdosod', 'abroad-ksdk', '2023-12-12', '4-6 months', 'Yes', 'Above â‚±100,000', 'Part-time', 1, '0', 'pspoasao', 'osdosd', 'uploads/employment_proof/emp_proof_190_1764410189_692ac34d56527.png'),
(152, 191, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(157, 196, 'Unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'No', 'prefer-not-to-say', 'N/A', 0, '0', 'None', 'None', NULL),
(158, 200, 'Employed', 'Software Developer', 'Private Agency - Iznz', 'abroad-Jzjzjz', '2025-11-06', '2-3 months', '', 'â‚±40,000 - â‚±60,000', 'Regular/Permanent', 1, '0', 'Jxjxjj', 'Ixixx', 'uploads/employment_proof/emp_proof_200_1764419236_692ae6a45d041.jpg'),
(159, 201, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(162, 204, 'Unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'No', 'prefer-not-to-say', 'N/A', 0, '0', 'None', 'None', NULL),
(163, 205, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(164, 206, 'Employed', 'App devloper', 'Private Agency - Calongis', 'local-Carmen CDO', '2024-12-02', 'More than 1 year', 'Yes', 'â‚±25,000 - â‚±40,000', 'Part-time', 0, '0', 'Carmen CDO', 'Fullter react', 'uploads/employment_proof/emp_proof_206_1764629135_692e1a8f96ca5.png'),
(166, 208, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(167, 209, 'employed', 'electrical enginner', 'Government Agency - camelco', 'local-mambajao/camiguin', '2023-12-12', '7-12-months', 'yes', '40k-60k', 'project-based', 1, '0', 'pandan/mambajao/camiguin', '', 'uploads/employment_proof/emp_proof_209_1764799963_6930b5dbcf3a5.png'),
(168, 210, 'employed', 'Game developer', 'Government Agency - Mlbb', 'local-Cagayanderoo Misamis Oriental ', '2021-12-04', '2-3-months', 'yes', '60k-100k', 'regular', 0, '0', 'Carmen street Cagayan de oro', 'Prgormming', 'uploads/employment_proof/emp_proof_210_1764810976_6930e0e0f23fe.png'),
(169, 211, 'employed', 'Electrician ', 'Private Agency - ita', 'local-camiguin/phillippines', '2015-12-04', '2-3-months', 'yes', '40k-60k', 'part-time', 1, '0', 'Carmen street Cagayan de oro', 'Wissi', 'uploads/employment_proof/emp_proof_211_1764811539_6930e313633df.png'),
(170, 212, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL),
(171, 213, 'Employed', 'Electrician', 'None', 'local-Secret nga', '2019-12-04', '4-6 months', '', 'â‚±25,000 - â‚±40,000', 'Project-based', 1, '0', 'Secret', 'Wiring', 'uploads/employment_proof/emp_proof_213_1764812351_6930e63f35f4a.jpeg'),
(172, 214, 'Employed', 'software engineer', 'Government Agency - Mlbb', 'abroad-guandong/china', '2023-12-12', '4-6 months', 'Yes', 'â‚±40,000 - â‚±60,000', 'Regular/Permanent', 0, '0', 'guandong milan china', 'programming  such python js flutter html css mysql and other..', 'uploads/employment_proof/emp_proof_214_1764815363_6930f203bd872.png'),
(173, 215, 'Employed', 'software engineer', 'Government Agency - MLBB', 'local-carmermen/cdio', '2023-12-12', '7-12 months', 'Yes', 'â‚±60,000 - â‚±100,000', 'Regular/Permanent', 0, '0', 'carmen cagayan de oro', 'programming such html css mysql python java etch...', 'uploads/employment_proof/emp_proof_215_1764830686_69312dde5817b.jpg'),
(174, 216, 'unemployed', 'None', 'None', 'not-applicable', NULL, 'not-applicable', 'no', 'prefer-not-to-say', 'N/A', NULL, '0', 'None', 'None', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `further_studies_info`
--

CREATE TABLE `further_studies_info` (
  `further_study_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_pursuing_further_studies` tinyint(1) DEFAULT NULL,
  `school_name` varchar(255) DEFAULT NULL,
  `program` varchar(255) DEFAULT NULL,
  `level_of_study` varchar(50) DEFAULT NULL,
  `reason_for_further_studies` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `further_studies_info`
--

INSERT INTO `further_studies_info` (`further_study_id`, `user_id`, `is_pursuing_further_studies`, `school_name`, `program`, `level_of_study`, `reason_for_further_studies`) VALUES
(86, 114, 0, '', '', '', ''),
(90, 118, 1, 'xiu', 'asdh', 'Certificate Program', 'sxk'),
(92, 120, 0, '', '', '', ''),
(93, 121, 0, '', '', '', ''),
(94, 122, 0, '', '', '', ''),
(95, 124, 0, '', '', '', ''),
(96, 125, 0, '', '', '', ''),
(97, 126, 0, 'CPSC', 'BSIT', 'diploma', ''),
(98, 127, 0, '', '', '', ''),
(99, 128, 0, '', '', '', ''),
(100, 129, 0, '', '', '', ''),
(101, 130, 0, '', '', '', ''),
(102, 131, 1, 'Camiguin ', 'Diploma', 'diploma', ''),
(103, 132, 1, 'xu university', 'bscs', 'Doctorate/PhD', ''),
(104, 133, 0, 'xu university', '', '', ''),
(105, 134, 1, 'no', '', '', ''),
(106, 135, 0, '', '', '', ''),
(107, 136, 1, 'leceo de cagayan', 'bachelor of Science and information Technology', 'Doctorate/PhD', 'kaisi'),
(108, 137, 0, '', '', '', ''),
(111, 140, 0, '', '', '', ''),
(112, 141, 0, '', '', '', ''),
(115, 145, 0, '', '', '', ''),
(117, 147, 0, '', '', '', ''),
(119, 157, 0, '', '', '', ''),
(123, 161, 0, '', '', '', ''),
(124, 162, 0, '', '', '', ''),
(125, 163, 0, '', '', '', ''),
(128, 166, 0, '', '', '', ''),
(129, 167, 0, '', '', '', ''),
(130, 168, 0, '', '', '', ''),
(131, 169, 1, 'CPSC', 'BSIT', 'diploma', ''),
(132, 170, 0, 'Edong national school ', '.', 'doctorate', 'Ohyessss '),
(133, 171, 0, '', '', '', ''),
(134, 172, 0, '', '', '', ''),
(135, 173, 0, '', '', '', ''),
(136, 174, 0, 'CPSC', 'ENGINEERING', 'masters', ''),
(137, 175, 0, '', '', '', ''),
(138, 177, 0, '', '', '', ''),
(139, 178, 0, '', '', '', ''),
(140, 179, 0, '', '', '', ''),
(141, 180, 0, '', '', '', ''),
(143, 182, 0, '', '', '', ''),
(144, 183, 0, '', '', '', ''),
(145, 184, 0, '', '', '', ''),
(146, 185, 0, NULL, NULL, NULL, NULL),
(147, 186, 0, NULL, NULL, NULL, NULL),
(148, 187, 0, NULL, NULL, NULL, NULL),
(149, 188, 0, NULL, NULL, NULL, NULL),
(151, 190, 1, 'os', 'so', 'Master\'s Degree', 'ksdk'),
(152, 191, 0, NULL, NULL, NULL, NULL),
(157, 196, 1, 'dsdf', 'dfd', '', ''),
(158, 200, 0, '', '', '', ''),
(159, 201, 1, 'National University', 'Bachelor Of Tourism Management', 'masters', ''),
(162, 204, 1, 'Camiguin Polytechnic State College', 'ksdk', 'Certificate Program', 'ksdkd'),
(163, 205, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(164, 206, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(166, 208, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(167, 209, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(168, 210, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(169, 211, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(170, 212, 1, 'Camiguin Polytechnic State College', 'Bachelor of Science in Information Technology', 'masters', 'Mama'),
(171, 213, 1, 'Camiguin Polytechnic State College', 'Bachelor of Science in Information Technology', 'Diploma', 'Znnz'),
(172, 214, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(173, 215, 0, 'N/A', 'N/A', 'N/A', 'N/A'),
(174, 216, 0, 'N/A', 'N/A', 'N/A', 'N/A');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `sender_type` enum('admin','alumni','contact') NOT NULL,
  `sender_email` varchar(255) DEFAULT NULL,
  `sender_name` varchar(255) DEFAULT NULL,
  `recipient_id` int(11) NOT NULL,
  `recipient_type` enum('admin','alumni') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message_content` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  `status` enum('draft','sent','delivered','failed') DEFAULT 'sent',
  `reply_to` int(11) DEFAULT NULL,
  `deleted_by_sender` tinyint(1) DEFAULT 0,
  `deleted_by_recipient` tinyint(1) DEFAULT 0,
  `priority` enum('low','normal','high') DEFAULT 'normal',
  `message_type` enum('personal','announcement','system') DEFAULT 'personal',
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `sender_type`, `sender_email`, `sender_name`, `recipient_id`, `recipient_type`, `subject`, `message_content`, `sent_at`, `is_read`, `status`, `reply_to`, `deleted_by_sender`, `deleted_by_recipient`, `priority`, `message_type`, `attachments`, `created_at`, `updated_at`, `email_sent`, `recipient_email`) VALUES
(191, 35, 'admin', 'ashukaashuko@gmail.com', 'IECS Admin', 0, '', 'Re: Contact Form Message from Boknoy Ognolok', 'hashfdhf', '2025-11-04 08:24:14', 1, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-11-04 08:24:14', '2025-11-04 08:24:14', 0, 'ognoloph@gmail.com'),
(207, NULL, 'contact', 'kokoy@gmail.com', 'bentol haha', 16, 'admin', 'Contact Form Message from bentol haha', 'Contact form submission:\n\nName: bentol haha\nEmail: kokoy@gmail.com\n\nMessage:\nksksdjk', '2025-11-29 11:55:06', 1, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-11-29 11:55:06', '2025-12-03 10:56:26', 0, NULL),
(208, NULL, 'contact', 'kokoy@gmail.com', 'bentol haha', 38, 'admin', 'Contact Form Message from bentol haha', 'Contact form submission:\n\nName: bentol haha\nEmail: kokoy@gmail.com\n\nMessage:\nksksdjk', '2025-11-29 11:55:06', 1, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-11-29 11:55:06', '2025-11-29 11:55:41', 0, NULL),
(211, NULL, 'contact', 'lipangbenjoy41@gmail.com', 'Ben joy Lipang', 16, 'admin', 'Contact Form Message from Ben joy Lipang', 'Contact form submission:\n\nName: Ben joy Lipang\nEmail: lipangbenjoy41@gmail.com\n\nMessage:\nGood morning sir/mam I forgot my password can you remember?', '2025-12-04 01:42:07', 0, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-12-04 01:42:07', '2025-12-04 01:42:07', 0, NULL),
(212, NULL, 'contact', 'lipangbenjoy41@gmail.com', 'Ben joy Lipang', 40, 'admin', 'Contact Form Message from Ben joy Lipang', 'Contact form submission:\n\nName: Ben joy Lipang\nEmail: lipangbenjoy41@gmail.com\n\nMessage:\nGood morning sir/mam I forgot my password can you remember?', '2025-12-04 01:42:07', 1, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-12-04 01:42:07', '2025-12-04 04:44:56', 0, NULL),
(213, 16, 'admin', 'ashukaashuko@gmail.com', 'IECS Admin', 0, '', 'Re: Contact Form Message from Ben joy Lipang', 'you can now log in on form ....', '2025-12-04 02:34:02', 1, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-12-04 02:34:02', '2025-12-04 02:34:02', 0, 'lipangbenjoy41@gmail.com'),
(214, NULL, 'contact', 'lipangbenjoy41@gmail.com', 'Eirng Ero', 16, 'admin', 'Contact Form Message from Eirng Ero', 'Contact form submission:\n\nName: Eirng Ero\nEmail: lipangbenjoy41@gmail.com\n\nMessage:\nKsmsma', '2025-12-10 22:48:32', 0, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-12-10 22:48:32', '2025-12-10 22:48:32', 0, NULL),
(215, NULL, 'contact', 'lipangbenjoy41@gmail.com', 'Eirng Ero', 40, 'admin', 'Contact Form Message from Eirng Ero', 'Contact form submission:\n\nName: Eirng Ero\nEmail: lipangbenjoy41@gmail.com\n\nMessage:\nKsmsma', '2025-12-10 22:48:32', 0, 'sent', NULL, 0, 0, 'normal', 'personal', NULL, '2025-12-10 22:48:32', '2025-12-10 22:48:32', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `personal_info`
--

CREATE TABLE `personal_info` (
  `personal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `sex` varchar(10) NOT NULL,
  `date_of_birth` date NOT NULL,
  `civil_status` varchar(20) NOT NULL,
  `email_address` varchar(255) NOT NULL,
  `mobile_number` varchar(20) NOT NULL,
  `state_province_region` varchar(100) NOT NULL,
  `zip_postal_code` varchar(10) NOT NULL,
  `facebook_account` varchar(255) DEFAULT NULL,
  `present_address` text NOT NULL,
  `permanent_address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `personal_info`
--

INSERT INTO `personal_info` (`personal_id`, `user_id`, `first_name`, `middle_name`, `last_name`, `sex`, `date_of_birth`, `civil_status`, `email_address`, `mobile_number`, `state_province_region`, `zip_postal_code`, `facebook_account`, `present_address`, `permanent_address`) VALUES
(99, 114, 'Sarah', 'Grace', 'Johnson', 'Male', '2021-12-19', 'Single', 'maria@gmail.com', '09348485845854', 'camiguin', '9100', 'benjie', 'yumbing mambajao camiguin', ''),
(103, 118, 'Jose', 'Reyes', 'Garcia', 'Female', '2011-12-11', 'Married', 'josephine@gmail.com', '09348343858', 'camiguin', '9100', 'josephine', 'yumbing mambajao camiguin', ''),
(105, 120, 'junjun', 'jasd', 'jkjk', 'male', '1998-12-12', 'single', 'junjun@gmail.com', '09347347347', 'camiguin', '9100', 'bench', 'yumbing mambajao camiguin', ''),
(106, 121, 'Maria', 'Cruz', 'Santos', 'female', '1999-12-12', 'married', 'santosmaria@gmail.com', '0935634634734', 'camiguin', '9100', 'bench', 'yumbing mambajao camiguin', ''),
(107, 122, 'benjamine', 'sabacajanseshsh', 'lipang', 'Male', '1970-11-22', 'Married', 'benjamine@gmail.com', '09347347347', 'camiguin', '9100', 'benjamine', 'yumbing mambajao camiguin', ''),
(108, 124, 'josephine', 'somontan', 'lipang', 'female', '1972-12-12', 'married', 'josephinina@gmail.com', '09348348384', 'camiguin', '9100', 'joy', 'yumbing mambajao camiguin', 'Yumbing Mambajao Camiguin'),
(109, 125, 'joseph', 'denque', 'lipang', 'Male', '1999-12-10', 'Married', 'joseph@gmail.com', '09329233948348', 'camiguin', '9100', 'joseph', 'yumbing mambajao camiguin', 'Yumbing Mambajao Camiguin'),
(110, 126, 'Ma. Genda', 'Abucayon', 'Veloso', 'female', '2002-07-08', 'single', 'velosogenda816@gmail.com', '+639153861724', 'camiguin', '9104', ' Ma Genda Veloso', 'POBLACION CATARMAN CAMIGUIN', 'POBLACION CATARMAN CAMIGUIN '),
(111, 127, 'Jamaica JeanMindoro', 'Mindoro', 'Salaosao', 'female', '2002-01-01', 'single', 'jamaicasalaosao@gmail.com', '09754839701', 'camiguin', '9100', 'Jamaica Salaosao', 'Quiboro Poblacion Camiguin', 'Quiboro Poblacion Camiguin'),
(112, 128, 'Carmel Joy', 'Mindoro', 'Gamo', 'Female', '2002-02-16', 'Single', 'carmeljoygamo03@gmail.com', '09358567168', 'camiguin', '9100', 'Carmel Joy Gamo', 'Quiboro Mambajao Camiguin', ''),
(113, 129, 'Rhea Mae', 'Bunglay', 'Repolidon', 'Female', '2002-11-08', 'Single', 'rheamaerepolidon10@gmail.com', '09066010049', 'camiguin', '910', 'Rhea Mae Repolidon', 'Mabini St. Poblacion, Mambajao, Camiguin', ''),
(114, 130, 'mary grace', 'mejoc', 'dagondon', 'female', '2002-10-27', 'single', 'marygracedagondon07@gmail.com', '09061655360', 'camiguin', '9100', 'Grace Dagondon ', 'Tagdo, Mambajao, Camiguin ', 'Tagdo, Mambajao, Camiguin'),
(115, 131, 'Nikki Ann ', 'Duran', 'Cervantes', 'female', '2025-11-19', 'single', 'cervantesnikkiann0@gmail.com', '09165664633', 'camiguin', '9104', 'Nikki Ann Cervantes', 'Mainit Catarman Camiguin', 'Mainit Catarman Camiguin'),
(116, 132, 'barbara melicent', 'Silvano', 'Abregana', 'Female', '2002-12-10', 'Single', 'abreganabarbaramelicent@gmail.com', '09123456789', 'camiguin', '9104', 'Barbara Melicent S. Abregana', 'Catibac, Catarman, Camiguin', ''),
(117, 133, 'Donabelle', 'Sumanga', 'Rangel', 'Female', '2003-08-02', 'Single', 'donabellerangel@gmail.com', '+639352962944', 'camiguin', '9100', 'Donabelle Rangel', 'Naasag, Mambajao, Camiguin', ''),
(118, 134, 'Benjamin', 'Pascual', 'Gutierrez', 'Male', '2023-12-09', 'Single', 'guttirez@gmail.com', '093843858458', 'camiguin', '91020', 'jane', 'yumbing mambajao camiguin', 'yumbini'),
(119, 135, 'bonji', 'aguhay', 'agogo', 'male', '1988-12-04', 'married', 'lipangbenjoy41@gmail.com', '093268646464', 'camiguin', '9100', 'Bonji agogo', 'Yumbing Mambajao Camiguin', 'YUMBING MAMBAJAO CAMIGUIN'),
(120, 136, 'Melissa', 'Olivares', 'Soriano', 'Male', '2023-12-10', 'Married', 'mea@gmail.com', '0935838348', 'albay', '9230', 'millds', 'yum', ''),
(121, 137, 'Gregory', 'Esguerra', 'Marquez', 'Male', '2016-05-09', 'Single', 'gregory@gmail.com', '09091984690', 'misamis-occidental', '7214', 'Gregory  M', 'Tangub City, Misamis Occidental', 'Camputhaw, Cebu City'),
(130, 145, 'Francis', 'Mercado', 'Aguilar', 'male', '2023-12-12', 'single', 'agular@gmail.com', '093483848374', 'camiguin', '9100', 'ksdks', 'yumbing mambajao camiguin', 'Yumbing Mambajao Camiguin'),
(134, 157, 'Vincent', 'Francisco', 'Mendoza', 'male', '2023-12-12', 'single', 'sdisdi@gmail.com', '09348485485', 'camiguin', '9100', 'benjyo lipang', 'yumbing mambajao camiguin', 'Yumbing Mambajao Camiguin'),
(145, 166, 'Boknoy', 'Gnolok', 'Olok', 'Male', '2025-11-06', '', 'boknoy@gmail.com', '094164', 'Camiguin', '9100', '', 'Yumbing', 'YUMBING MAMBAJAO CAMIGUIN'),
(146, 167, 'Ubaidah', 'Estrada', 'Toma', 'female', '2002-07-12', 'single', 'ubaidahestradatoma@gmail.com', '+63516546787', 'camiguin', '9103', 'Ubaidah Estrada Toma', 'Poblacion, Sagay, Camiguin', ''),
(147, 168, 'Rey Ann', 'Opeï¿½a', 'Gantalao', 'female', '2001-11-26', 'single', 'gantalaoreyann0120@gmail.com', '123', 'camiguin', '9100', 'REY ANN ', 'Tagdo', ''),
(148, 169, 'Jannah', 'R', 'Magdales', 'female', '2001-10-01', 'single', 'magdalesjannah@gmail.com', '9639398851', 'camiguin', '9100', 'Jannah Magdales ', 'Timogsay', 'Timogsay'),
(149, 170, 'Aljun Mar', 'Clavite', 'Cultura', 'male', '2003-07-08', 'single', 'aljunmar08@gmail.com', '09518874506', 'camiguin', '9102', 'Aljungwapokaayu', 'Liong mabuhay', 'Liong mabuhay'),
(150, 171, 'Lymoel', 'Macomao', 'Molo', 'Male', '2025-11-25', 'Married', 'mololymoel@gmail.com', '09977852908', 'camiguin', '9100', 'Molo', 'Yumbing', ''),
(151, 172, 'Isabel', 'Rodriguez', 'Gonzalesys', 'male', '2005-11-26', 'single', 'ginzales@gmil.com', '092313464658', 'camiguin', '9100', 'Nelly gonzales', 'Anito mambajao camiguin', ''),
(152, 173, 'Liezel', '', 'Palaca', 'Female', '1998-02-13', 'Married', 'lebarnesliezel14@gmail.com', '09069520339', 'camiguin', '9100', 'Lee Zeel', 'Yumbing, Mambajao', ''),
(153, 174, 'Mhay', 'Ponce', 'Yawing', 'female', '2003-05-07', 'single', 'mhayyawing7@gmail.com', '09464784547', 'camiguin', '9103', 'Mhay Yawing', 'Kilon-ac Bonbon Sagay', 'Kilon-ac Bonbon Sagay'),
(154, 175, 'Sarah', 'Grace', 'Johnson', 'female', '2001-12-12', 'married', 'sarah.johnson@email.com', '0934838484584', 'camiguin', '9102', 'srah genorimo', 'lawigan catarman', ''),
(155, 177, 'Felipe', 'Torres', 'Lopez', 'Female', '2023-12-11', 'Married', 'fliepe@gmail.com', '093283483478', 'camiguin', '9100', 'jsds', 'kassfdsf', ''),
(156, 147, 'checil', '', 'semitara', '', '0000-00-00', '', 'checil@gmail.com', '09347374734', '', '', '', '', ''),
(157, 178, 'Maria', 'Cruz', 'Santos', 'Female', '2023-12-11', 'Married', 'lolo@gmail.com', '03483743757457', 'camiguin', '9100', 'maria lano', 'kasasfks', 'ksdks'),
(158, 179, 'jane', 'doe', 'bunal', 'Female', '2003-12-19', 'Married', 'janebunae@gmail.com', '0923384834', 'cagayan', '9100', 'jane bunal doe', 'yumbing mambajao camiguin', ''),
(159, 180, 'Eduardo', 'Santiago', 'Rivera', 'Male', '2006-11-12', 'Married', 'eduardo@gmail.com', '0935646464', 'camiguin', '9100', 'Eduardo tuna', 'Yumbing Mambajao camiguin', ''),
(161, 182, 'Ana', 'Lopez', 'Martinez', 'male', '2023-12-12', 'divorced', 'martinse@gmail.com', '0924834374', 'camiguin', '9100', 'ana', 'yum', ''),
(162, 183, 'Veronica', 'Aquino', 'Domingo', 'female', '2003-12-12', 'married', 'veronica@gmail.com', '093478347374', 'camiguin', '9100', 'veronica', 'yumbing mambajao camiguin', ''),
(163, 184, 'Fernando', 'Magno', 'Cruz', 'male', '1999-12-12', 'single', 'fernando@gmail.com', '093848348', 'bataan', '9100', 'skdskdk', 'yumbing mambajao camiguin', 'lsdkskd'),
(164, 185, 'Gabriela', 'Torres', 'Lopez', 'female', '2002-12-12', 'married', 'grabrel@gmail.com', '093848348', 'antique', '9120', 'grabreka', 'yumbing mambajao camiguin', ''),
(166, 187, 'Daniel', 'Cruz', 'Manalo', 'male', '2025-11-13', 'single', 'dnaiel@gmail.com', '09532346644', 'camiguin', '8102', 'Nmbadinrla ceads', 'Sjanha', 'Jzjs'),
(167, 188, 'buang', 'ka', 'kalay', 'male', '2025-11-06', 'single', 'gago@gmail.com', '09356454', 'bohol', '9120', 'Nsns', 'Jsjs', 'Jsjs'),
(169, 190, 'jomar', 'palaotog', 'calustre', 'Male', '2002-12-11', 'Married', 'jomar@gmail.com', '09594594', 'camarines-norte', '9230', 'jomar', 'Lawigan, Catarman, Camiguin', ''),
(170, 191, 'edcel', 'sheeran', 'dave', 'male', '2002-12-12', 'married', 'edcel@gmail.com', '0934837473', 'apayao', '9100', 'jsfdsjfd', 'yumbing mambajao camiguin', ''),
(175, 196, 'kokoy', 'rusiia', 'inelipang', 'Male', '1999-12-08', 'Single', 'kokoy@gmail.com', '0943948348', 'basilan', '92392', 'dfdisfjksdk', 'kdks', 'ozszds'),
(176, 200, 'Dagohoy', 'Untwa', 'Dagol', 'Male', '2025-11-03', 'Married', 'dagol@gmail.com', '09834346464', 'basilan', '9100', 'Gahiaja', 'JJssj', 'Jzjzjz'),
(177, 201, 'Harold Nievo', 'Amayan', 'Arat', 'male', '2003-09-06', 'single', 'aratharold@gmail.com', '09295795072', 'cavite', '9101', 'https://www.facebook.com/profile.php?id=61583520630772', 'San Roque, Mahinog, Camiguin, Province', 'San Roque, Mahinog, Camiguin, Province'),
(180, 204, 'indo', 'Loling', 'india', 'Male', '2023-12-10', 'Married', 'indo@gmail.com', '0934343848', 'camiguin', '9230', 'indo', 'yumbing mambajao camiguin', 'Yumbing Mambajao Camiguin'),
(182, 206, 'John', 'Smith', 'Doe', 'Male', '1999-12-10', 'Single', 'johndoe@gmail.com', '0935646494664', 'camiguin', '9100', 'John doe', 'Yumbing Mambajao Camiguin', ''),
(185, 209, 'jhon', 'banggot', 'velscez', 'male', '2001-12-12', 'single', 'jhon_velzeces@gmail.com', '0934734737', 'camiguin', '9100', 'jhon banggot', 'yumbing mambajao camiguin', ''),
(186, 210, 'Angelica', 'Gomez', 'Valencia', 'female', '1999-12-04', 'single', 'vapencia@gmail.com', '0935649464', 'camiguin', '9100', 'Valencia angelica', 'Agoho mambajao camiguin', ''),
(188, 212, 'ronron', 'fredo', 'kilat', 'male', '1995-12-04', 'married', 'roni@gmail.com', '093834946464', 'camiguin', '9100', 'Roni roni', 'Yumbing', 'Yumbing '),
(189, 213, 'ryan', 'tobermo', 'baklayo', 'Male', '1996-12-03', 'Married', 'ryan@gmail.com', '09343494994', 'camiguin', '9100', 'Ryan tabermo baklayo', 'Payahan mambajao camiguin', ''),
(190, 214, 'mary grace', 'lucagbo', 'cagatin', 'Female', '2002-12-22', 'Married', 'marygrace@gmail.com', '092747272372', 'camiguin', '9100', 'mary grace manticajho', 'manila pasay phillippines', ''),
(191, 215, 'kier', 'Smith', 'watashi', 'Male', '2002-12-11', 'Single', 'kier@gmail.com', '09347845754754', 'camiguin', '9100', 'kieer wastahi wasta', 'agoho mambajao camiguin', ''),
(192, 216, 'M Jay', 'Rugay', 'Jurado', 'male', '2003-10-14', 'single', 'juradogwapo@gmail.com', '045945854', 'ilocos-norte', '9100', 'mjay', 'yumbing mambajao ', '');

-- --------------------------------------------------------

--
-- Table structure for table `professional_licensure`
--

CREATE TABLE `professional_licensure` (
  `licensure_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `took_board_exam` tinyint(1) DEFAULT NULL,
  `board_exam_taken` varchar(255) DEFAULT NULL,
  `date_passed` date DEFAULT NULL,
  `professional_certifications` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `professional_licensure`
--

INSERT INTO `professional_licensure` (`licensure_id`, `user_id`, `took_board_exam`, `board_exam_taken`, `date_passed`, `professional_certifications`) VALUES
(85, 114, 0, '', '0000-00-00', ''),
(89, 118, 1, 'tesda nc exma/ civil service exam / napolcome exam', '2024-12-12', 'ksxk'),
(91, 120, 0, '', '0000-00-00', ''),
(92, 121, 0, '', '0000-00-00', ''),
(93, 122, 1, 'Civil Service Exam', '2011-12-12', ''),
(94, 124, 1, 'Civil Service Exam', '2010-12-12', 'f'),
(95, 125, 1, 'napolcom/firing', '2022-12-12', 'ask'),
(96, 126, 0, 'None', '0000-00-00', ''),
(97, 127, 0, '', '0000-00-00', ''),
(98, 128, 0, '', '0000-00-00', ''),
(99, 129, 0, 'None', '0000-00-00', ''),
(100, 130, 0, 'Civil Service Exam', '0000-00-00', ''),
(101, 131, 1, 'Civil Service Exam', '2025-07-19', ''),
(102, 132, 1, 'Civil Service Exam', '2025-11-19', ''),
(103, 133, 0, '', '0000-00-00', ''),
(104, 134, 1, 'PRC', '0000-00-00', ''),
(105, 135, 0, '', '0000-00-00', ''),
(106, 136, 0, '', '0000-00-00', ''),
(107, 137, 1, 'PRC', '0000-00-00', ''),
(110, 140, 1, 'resda/civil service', '2022-12-12', 'as'),
(111, 141, 0, '', '0000-00-00', ''),
(114, 145, 0, 'None', '0000-00-00', ''),
(116, 147, 0, 'None', '0000-00-00', ''),
(118, 157, 0, '', '0000-00-00', ''),
(122, 161, 0, '', '0000-00-00', ''),
(123, 162, 0, '', '0000-00-00', ''),
(124, 163, 0, '', '0000-00-00', ''),
(127, 166, 0, '', '0000-00-00', ''),
(128, 167, 0, 'PRC', '0000-00-00', ''),
(129, 168, 0, '', '0000-00-00', ''),
(130, 169, 0, 'None', '0000-00-00', ''),
(131, 170, 1, 'Civil Service Exam', '2025-11-25', '.'),
(132, 171, 0, '', '0000-00-00', ''),
(133, 172, 0, '', '0000-00-00', ''),
(134, 173, 1, 'Licensure Examination for Teachers', '2023-03-18', ''),
(135, 174, 0, 'TESDA NC Exam', '2024-08-29', ''),
(136, 175, 0, '', '0000-00-00', ''),
(137, 177, 0, '', '0000-00-00', ''),
(138, 178, 0, '', '0000-00-00', ''),
(139, 179, 0, '', '0000-00-00', ''),
(140, 180, 0, '', '0000-00-00', ''),
(142, 182, 0, '', '0000-00-00', ''),
(143, 183, 0, '', '0000-00-00', ''),
(144, 184, 0, '', '0000-00-00', ''),
(145, 185, 0, NULL, NULL, NULL),
(146, 186, 0, NULL, NULL, NULL),
(147, 187, 0, NULL, NULL, NULL),
(148, 188, 0, NULL, NULL, NULL),
(150, 190, 1, 'TESDA NC Exam', '2022-12-12', 'asj'),
(151, 191, 0, NULL, NULL, NULL),
(156, 196, 0, '', '0000-00-00', ''),
(157, 200, 1, 'Orc cse tes', '2025-11-05', 'Zjjsjs'),
(158, 201, 0, '', '0000-00-00', ''),
(161, 204, 0, 'None', NULL, 'N/A'),
(162, 205, 1, 'Civil service/prc/napolcon', '2025-12-05', 'Jzjz'),
(163, 206, 0, 'None', NULL, 'N/A'),
(165, 208, 0, 'None', NULL, 'N/A'),
(166, 209, 0, 'None', NULL, 'N/A'),
(167, 210, 1, 'Tesda cse orc napolocom', '2018-12-24', 'Kaks'),
(168, 211, 0, 'None', NULL, 'N/A'),
(169, 212, 1, 'PRC', '2025-12-09', 'Kzmz'),
(170, 213, 1, 'PRC', '2005-12-04', 'MMz'),
(171, 214, 1, 'napolcom/ tesda Nc civil/ services', '2026-12-12', ''),
(172, 215, 1, 'napolcom/cse/tesda nc', '2025-12-12', '..'),
(173, 216, 0, 'None', NULL, 'N/A');

-- --------------------------------------------------------

--
-- Table structure for table `program_feedback`
--

CREATE TABLE `program_feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `curriculum_helpful` varchar(50) DEFAULT NULL,
  `education_quality_rating` int(11) DEFAULT NULL,
  `course_relevance_rating` int(11) DEFAULT NULL,
  `faculty_quality_rating` int(11) DEFAULT NULL,
  `lab_facilities_rating` int(11) DEFAULT NULL,
  `library_services_rating` int(11) DEFAULT NULL,
  `employment_preparation` varchar(50) DEFAULT NULL,
  `skills_to_add` text DEFAULT NULL,
  `most_valuable_courses` text DEFAULT NULL,
  `least_valuable_courses` text DEFAULT NULL,
  `suggestions_for_improvement` text DEFAULT NULL,
  `additional_comments` text DEFAULT NULL,
  `recommend_program` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `program_feedback`
--

INSERT INTO `program_feedback` (`feedback_id`, `user_id`, `curriculum_helpful`, `education_quality_rating`, `course_relevance_rating`, `faculty_quality_rating`, `lab_facilities_rating`, `library_services_rating`, `employment_preparation`, `skills_to_add`, `most_valuable_courses`, `least_valuable_courses`, `suggestions_for_improvement`, `additional_comments`, `recommend_program`, `created_at`) VALUES
(85, 114, 'Not Helpful', 3, 3, 4, 5, 4, 'Well Prepared', '', '', '', '', '', 'Definitely Not', '2025-11-28 22:10:45'),
(89, 118, 'Helpful', 4, 4, 2, 2, 3, 'Well Prepared', 'xak', 'ksk', 'lkkl', '', '', 'Definitely Yes', '2025-11-28 22:10:45'),
(91, 120, 'somewhat-helpful', 4, 3, 3, 4, 4, 'well', '', '', '', '', '', 'probably', '2025-11-28 22:10:45'),
(92, 121, 'somewhat-helpful', 5, 5, 5, 5, 5, 'very-well', 'sj', 'ksxk', 'kskd', 'sxk', 'ks', 'probably', '2025-11-28 22:10:45'),
(93, 122, 'Helpful', 5, 5, 3, 4, 4, 'Very Well Prepared', 'll;', 'lad', 'lsc', 'Palaotog ka joyy hahaja', 'lsdsdl', 'Probably Yes', '2025-11-28 22:10:45'),
(94, 124, 'somewhat-helpful', 4, 5, 5, 4, 2, 'well', 'd', '', '', '', '', 'probably', '2025-11-28 22:10:45'),
(95, 125, 'Very Helpful', 4, 2, 4, 3, 3, 'Well Prepared', 'aj', 's', 'osd', 'osd', 'os', 'Probably Yes', '2025-11-28 22:10:45'),
(96, 126, 'helpful', 5, 0, 5, 5, 5, 'well', '', '', '', '', '', 'probably', '2025-11-28 22:10:45'),
(97, 127, 'helpful', 3, 3, 3, 3, 3, 'well', '', '', '', '', '', 'maybe', '2025-11-28 22:10:45'),
(98, 128, 'Somewhat Helpful', 5, 0, 4, 4, 5, 'Not Prepared at All', '', '', '', 'fuckin this course ihate this becuase so much time in coding', '', 'Maybe', '2025-11-28 22:10:45'),
(99, 129, 'Very Helpful', 4, 5, 3, 3, 0, 'Well Prepared', '', '', '', '', 'Sarap mo bench', 'Definitely Yes', '2025-11-28 22:10:45'),
(100, 130, 'helpful', 5, 0, 0, 0, 0, '', '', '', '', '', '', 'definitely', '2025-11-28 22:10:45'),
(101, 131, 'not-helpful', 3, 3, 5, 0, 5, 'very-well', '', '', '', '', '', 'definitely', '2025-11-28 22:10:45'),
(102, 132, 'Helpful', 0, 0, 0, 0, 0, '', '', '', '', '', '', '', '2025-11-28 22:10:45'),
(103, 133, '', 0, 0, 0, 0, 0, '', '', '', '', '', '', '', '2025-11-28 22:10:45'),
(104, 134, 'Helpful', 4, 4, 5, 4, 4, 'Very Well Prepared', 'id', 'fdosfsokmgfsk smgk m', 'odf', 'ofd', 'odc', 'Probably Yes', '2025-11-28 22:10:45'),
(105, 135, 'Somewhat Helpful', 3, 2, 3, 4, 3, 'Well Prepared', 'Zkjzjx', 'Ejz', 'Ziiz', 'Izisz', 'Jzjsizuzu', 'Probably Yes', '2025-11-28 22:10:45'),
(106, 136, 'Very Helpful', 5, 5, 5, 4, 4, 'Very Well Prepared', 'ben', 'ben', 'ben', 'ben', 'ben', 'Maybe', '2025-11-28 22:10:45'),
(107, 137, 'Very Helpful', 4, 3, 5, 4, 3, 'Well Prepared', 'i dunno', 'IT ksddfj', 'recess', 'Dive deeper into AI', 'nothing', 'Definitely Yes', '2025-11-28 22:10:45'),
(110, 140, 'very-helpful', 5, 4, 5, 3, 5, 'well', 'l', 'o', 'k', 'i', 'o', 'probably-not', '2025-11-28 22:10:45'),
(111, 141, 'very-helpful', 4, 4, 4, 4, 5, 'very-well', 'osdsdo', 'osdo', 'osdo', '9sd', '0sd', 'probably', '2025-11-28 22:10:45'),
(114, 145, 'very-helpful', 5, 0, 0, 5, 4, 'very-well', 'f', 'u', 'c', 'k', 'up', 'maybe', '2025-11-28 22:10:45'),
(116, 147, 'Helpful', 3, 3, 5, 4, 5, 'Well Prepared', 'Jzjs', 'Jsjs', 'Ksks', 'Jjs', 'Ksjs', 'Maybe', '2025-11-28 22:10:45'),
(118, 157, 'somewhat-helpful', 3, 5, 0, 0, 0, 'adequately', '', '', '', '', '', 'probably', '2025-11-28 22:10:45'),
(122, 161, 'helpful', 3, 4, 4, 4, 4, 'well', 'Nzjz', 'JJs', 'Jzjz', 'Hzjz', 'Jzjz', 'maybe', '2025-11-28 22:10:45'),
(123, 162, 'helpful', 4, 4, 4, 5, 5, 'very-well', '', '', '', '', '', 'probably', '2025-11-28 22:10:45'),
(124, 163, 'somewhat-helpful', 4, 5, 5, 4, 5, 'adequately', '', '', '', '', '', 'probably', '2025-11-28 22:10:45'),
(127, 166, 'Somewhat Helpful', 4, 0, 0, 0, 0, '', '', '', '', 'Kzkz', '', 'Probably Yes', '2025-11-28 22:10:45'),
(128, 167, 'helpful', 4, 3, 4, 3, 3, 'well', 'Focus on hands on in order to very well prepared in real world especially in working. ', 'I think all subjects are valuable especially when you still pursuing a work related to the course. ', 'None.', 'To improve this course, the facilities must be adequately prepared to meet each student\'s need for practical experience, utilizing the necessary tools and equipment. This environment will enable students to cultivate their innovative potential and develop real-world competencies essential for the professional field.', 'While graduating from this course is a source of great pride, students must also be reminded to remain open-minded about the unexpected challenges that often arise in the professional world. They should be prepared to use their analytical and problem-solving skills, acquired through their academic studies, to effectively develop solutions when these situations occur.', 'definitely', '2025-11-28 22:10:45'),
(129, 168, '', 0, 0, 0, 0, 0, '', '', '', '', '', '', '', '2025-11-28 22:10:45'),
(130, 169, '', 4, 4, 4, 4, 4, 'well', '', '', '', '', '', 'maybe', '2025-11-28 22:10:45'),
(131, 170, 'helpful', 4, 4, 4, 3, 4, 'well', '.', '.', '.', '.', '.', 'definitely-not', '2025-11-28 22:10:45'),
(132, 171, 'Helpful', 4, 3, 3, 3, 3, 'Well Prepared', '', '', '', 'Very good,, maayoÂ²', 'Very good,, maayoÂ²', 'Probably Yes', '2025-11-28 22:10:45'),
(133, 172, 'helpful', 3, 5, 0, 4, 5, 'well', '', '', '', '', 'Wala na kuy ma comment', 'probably', '2025-11-28 22:10:45'),
(134, 173, 'Very Helpful', 5, 5, 5, 5, 5, 'Well Prepared', '', '', '', 'The system I already good, but adding these features will make it feel more engagement informative and user friendlyâ¤ï¸â¤ï¸â¤ï¸', '', 'Definitely Yes', '2025-11-28 22:10:45'),
(135, 174, 'very-helpful', 4, 5, 5, 5, 3, 'very-well', 'Hands on technical skills', 'System analysis', 'General education', 'I suggest the school should minimizes asking for sensitive or personal information that is not directly needed for academic or career purposes. Ensuring data privacy and simplifying requirements can make the process more comfortable and secure for students and graduates.\r\n', 'I hope the school continues to prioritize confidentiality and avoids collecting unnecessary personal details from students and alumni. This will help maintain trust and protect everyone\'s privacy.', 'maybe', '2025-11-28 22:10:45'),
(136, 175, 'very-helpful', 4, 3, 2, 4, 3, 'very-well', 'ksd', 'sdo', 'oaso', 'ayuha ning kurso kay chada ni kulang inyu gmait dapat complete namo next generation', 'osdo', 'probably', '2025-11-28 22:10:45'),
(137, 177, 'Not Helpful', 3, 3, 4, 4, 3, 'Well Prepared', '', '', '', 'iajfjsfjsdj aha hahahah', '', 'Maybe', '2025-11-28 22:10:45'),
(138, 178, 'Very Helpful', 5, 3, 5, 4, 5, 'Well Prepared', 'sdsd', 'osdsi', 'isdi', 'oasdo', 'osdo', 'Definitely Yes', '2025-11-28 22:10:45'),
(139, 179, '', 0, 0, 1, 0, 0, '', '', '', '', 'baba ero daw ako', 'asajsjdsdsd hahah hak', 'Probably Yes', '2025-11-28 22:10:45'),
(140, 180, 'Helpful', 4, 4, 0, 5, 4, 'Well Prepared', 'Jzsjzjs', 'Jzjz', 'Kzjz', 'Zkkz', 'Siks', 'Maybe', '2025-11-28 22:10:45'),
(142, 182, 'helpful', 0, 0, 0, 0, 0, '', '', '', '', '', '', 'maybe', '2025-11-28 22:10:45'),
(143, 183, 'helpful', 5, 4, 4, 5, 4, 'very-well', 'dfdf', 'isdi', 'osdo', 'hatdog', 'haahhaa ', 'maybe', '2025-11-28 22:10:45'),
(144, 184, 'helpful', 5, 4, 5, 4, 5, 'very-well', 'sds', 'osd', 'osdo', 'igit', 'djsfjdsjfdsjf', 'probably-not', '2025-11-28 22:10:45'),
(145, 185, 'helpful', 5, 4, 5, 5, 5, 'well', 'ggh', 'ussdj', 'isdsd', 'sdjsjd', 'wdhsdhshd', 'probably', '2025-11-28 22:10:45'),
(146, 186, 'helpful', 4, 4, 4, 4, 4, 'well', 'Ins', 'Kks', 'Ksks', 'Kaka', 'Hai bscs', 'probably', '2025-11-28 22:28:55'),
(147, 187, 'helpful', 4, 4, 5, 5, 4, 'very-well', 'Kzmz', '', '', '', '', 'definitely', '2025-11-28 22:34:40'),
(148, 188, 'helpful', 4, 4, 5, 5, 4, 'well', 'Mama', '', '', 'Shehshsh uahha', '', 'definitely', '2025-11-28 22:39:49'),
(150, 190, 'Helpful', 4, 4, 4, 5, 4, 'Well Prepared', 'lsd', 'lsdl', 'lsdl', 'olok nimojoy vsorr hhha', 'lsdl', 'Probably Yes', '2025-11-29 09:56:29'),
(151, 191, 'helpful', 5, 3, 5, 4, 4, 'adequately', 'haap', 'isdis', 'pwep', 'psdps', 'pspd', 'probably', '2025-11-29 10:02:06'),
(156, 196, 'Very Helpful', 0, 0, 0, 0, 0, '', '', '', '', 'hai brench lipang', '', 'Maybe', '2025-11-29 11:43:50'),
(157, 200, 'Helpful', 3, 0, 0, 0, 0, '', '', '', '', 'Hahaha weeew', '', 'Definitely Yes', '2025-11-29 12:27:16'),
(158, 201, 'very-helpful', 4, 5, 5, 4, 5, 'well', 'Skills and Knowledge', 'BSIT is one of the courses which is more helpful for the upcoming future', 'I don\'t know for now', 'More Improvents of Speaking Languages for communications', 'So far it was good enough.', 'definitely', '2025-11-29 13:07:39'),
(161, 204, 'Very Helpful', 5, 4, 4, 0, 0, '', '', '', '', 'ambot lang uyy', '', 'Definitely Yes', '2025-11-30 01:44:39'),
(162, 205, 'very-helpful', 4, 4, 0, 5, 4, 'well', 'Nznz', 'Kkz', 'Kzkz', 'Kzkzizkz', 'Izkkz', 'maybe', '2025-12-01 01:59:31'),
(163, 206, 'Helpful', 4, 4, 0, 5, 4, 'Well Prepared', 'Mzmz', 'Kzkz', 'Kzkz', 'Goodm opening isuugest that this system is nice.', 'Kzkz', 'Probably Yes', '2025-12-01 22:45:35'),
(165, 208, '', 0, 0, 0, 0, 0, '', '', '', '', 'Hahahahah', '', '', '2025-12-03 06:53:25'),
(166, 209, 'very-helpful', 4, 5, 4, 5, 4, 'well', 'kskds', 'osdo', 'lwdl', 'mornign g uys', 'asj', 'maybe', '2025-12-03 22:12:43'),
(167, 210, 'very-helpful', 5, 3, 4, 4, 4, 'adequately', 'Kmz', 'Ksks', 'Jjsj', 'I don\'t have a any suggestion on your system your system will Soo good on cpsc that\'s it', 'Jaja', 'maybe', '2025-12-04 01:16:16'),
(168, 211, 'very-helpful', 4, 4, 4, 4, 4, 'well', '', '', '', 'My recommends is your campus dugangan dapat Ang mga gamit dha Kay Wala kayao magamit sa mga Bata then dapat maayu motodlo dapat gyud I guide Ang mga student para sa kalamboan mao ra.', '', 'probably', '2025-12-04 01:25:39'),
(169, 212, 'very-helpful', 3, 5, 4, 4, 4, 'well', 'Mzz', 'Mmz', 'MMa', '', 'NK', 'definitely', '2025-12-04 01:29:48'),
(170, 213, 'Helpful', 3, 5, 3, 4, 3, 'Very Well Prepared', 'Jaja', 'Mzms', 'KKs', 'Nothing!!!!;)', '', 'Definitely Not', '2025-12-04 01:39:11'),
(171, 214, 'Helpful', 5, 3, 5, 5, 4, 'Very Well Prepared', 'N/A', '', '', 'iwant  to ehance your ...', '', 'Probably Yes', '2025-12-04 02:29:23'),
(172, 215, 'Very Helpful', 4, 4, 5, 5, 3, 'Very Well Prepared', 'n/a', '', '', '', 'nothing', 'Definitely Yes', '2025-12-04 06:44:46'),
(173, 216, 'very-helpful', 3, 4, 4, 4, 5, 'well', '', '', '', '', '', 'probably', '2025-12-04 09:32:42');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `gmail_account` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture_url` varchar(255) DEFAULT '/placeholder.svg?height=120&width=120',
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `gmail_account`, `password_hash`, `username`, `created_at`, `profile_picture_url`, `last_login`) VALUES
(114, 'maria@gmail.com', '$2y$10$m82HHcTdGVYbnk60RyagEedVV56E71phgyC2dgq5o7X1G5SXuAwly', 'benc', '2025-11-14 15:35:08', 'uploads/avatars/avatar_69174d05a96b4.png', '2025-11-14 17:25:06'),
(118, 'josephine@gmail.com', '$2y$10$m1xKs2XWbB3hZ0RBqgz0NehRYAqD5YNlxKhQqcDsRRPJcAvuzj3Ga', 'josephin4', '2025-11-16 12:01:58', '/placeholder.svg?height=120&width=120', '2025-11-16 13:08:37'),
(120, 'junjun@gmail.com', '$2y$10$VU1XflvWx/y9DsPFroWCp.sd2Arq6lleAtcam5ASv3j5VTaa/YiD2', 'junyyy', '2025-11-18 02:43:06', '/placeholder.svg?height=120&width=120', '2025-11-18 03:44:36'),
(121, 'santosmaria@gmail.com', '$2y$10$RNAqrlTVi/aLhwFye/.MOOe.W3VLDvEn4vRxroRKnekjDTTfZHF/i', 'maria', '2025-11-18 07:09:48', 'uploads/avatars/avatar_691c1db4213ec.png', '2025-11-18 08:11:10'),
(122, 'benjamine@gmail.com', '$2y$10$z7Xl9Z50BLiN7ei4uALZc.Blz6ZVaIr.ntpXYuTS4vx2hORp215lC', 'benjamine', '2025-11-18 08:18:07', 'uploads/avatars/avatar_69257819b9d78.png', '2025-11-25 17:34:05'),
(124, 'josephinina@gmail.com', '$2y$10$kmbEEb1j7LyJ0qegifkoru6MyibblGtnWCrYcTeHdI/WJoUpfDXdO', 'joy', '2025-11-18 08:28:46', 'uploads/avatars/avatar_691c2e9e247b4.png', '2025-11-18 09:30:01'),
(125, 'joseph@gmail.com', '$2y$10$.XpeGjH7qgh6RDvHMaXw4efBc8DKvmxXJ327Iz566PfH7t1kQeZ6C', 'joseph', '2025-11-18 08:38:26', 'uploads/avatars/avatar_691c31bd0fac4.png', '2025-11-18 09:43:31'),
(126, 'velosogenda816@gmail.com', '$2y$10$ZBn11KEKR1UFRrnF2bRAFOJ4MUVoKPDG9F2WEtJ0S41mN2TlExa2.', 'daxie', '2025-11-19 06:59:29', '/placeholder.svg?height=120&width=120', NULL),
(127, 'jamaicasalaosao@gmail.com', '$2y$10$qsXQ1q7FEMkJAiQpJkE/t.Y.C2G0PZeCcCdsdXnoWmWJWgK1/sQdG', 'Maica22', '2025-11-19 07:00:09', '/placeholder.svg?height=120&width=120', '2025-11-19 08:53:44'),
(128, 'carmeljoygamo03@gmail.com', '$2y$10$2vd1lSm83WqKgVx4nR1Xi.eS5.E60iAa8ktbuoHPltKsA8kz9ia8m', 'carmel', '2025-11-19 07:00:46', '/placeholder.svg?height=120&width=120', '2025-11-25 17:17:01'),
(129, 'rheamaerepolidon10@gmail.com', '$2y$10$C..mQ84.3mOznTKrSTXCMeZTLhzKPOhg18kp3ONQjUlYtIe0vCJTS', 'Mia', '2025-11-19 07:01:01', '/placeholder.svg?height=120&width=120', '2025-11-26 19:26:15'),
(130, 'marygracedagondon07@gmail.com', '$2y$10$INvcRcf8uGxQjaxiz55OC.Md81vst0.b2E7iRjZhmpubAJqagMUu.', 'Mary Grace', '2025-11-19 07:10:36', 'uploads/avatars/avatar_691f9cdf18f6e.png', '2025-11-29 06:36:36'),
(131, 'cervantesnikkiann0@gmail.com', '$2y$10$qYOlZUPz9mYBKn9IY1ov..Oh3T4KSMmkCiTLD50U9O7xZ.qz9OIZe', 'Nikki', '2025-11-19 07:12:08', '/placeholder.svg?height=120&width=120', '2025-11-20 18:04:31'),
(132, 'abreganabarbaramelicent@gmail.com', '$2y$10$ziR9pZ54o59vByppRS1M3.FrbZAppW8Uj.oBl08JnuOAD/TpkqkAq', 'Barbs', '2025-11-19 07:34:10', 'uploads/avatars/avatar_691dacdfee9c0.png', '2025-11-20 08:06:41'),
(133, 'donabellerangel@gmail.com', '$2y$10$Py3Ty2TAVlCFVuCNJwMzlemdMlk7r/3jK9scdbyqxfXz1IRwInB6e', 'Belle', '2025-11-19 07:44:29', '/placeholder.svg?height=120&width=120', '2025-11-30 10:01:05'),
(134, 'guttirez@gmail.com', '$2y$10$LKs129Bmeb0prkgqaYGs1uWwIFAXSPbnTvSKdn74pwhzlJ1/ytpZu', 'dosf', '2025-11-21 00:57:20', '/placeholder.svg?height=120&width=120', '2025-11-22 10:35:04'),
(135, 'lipangbenjoy41@gmail.com', '$2y$10$bnEJuC6bkhfs8dtTEfrF8OnmDdo26V0wtJmPecz4Tkj4Ae5zpjlDK', 'Admin', '2025-11-21 06:24:32', 'uploads/avatars/avatar_692006fade346.png', '2025-11-22 22:39:58'),
(136, 'mea@gmail.com', '$2y$10$kJdhvBqOIjk0ywQCRd0hROCP84ujoVdzl/whDE5Zg2UHMN5qGOGzi', 'benjs', '2025-11-21 11:59:58', '/placeholder.svg?height=120&width=120', '2025-11-21 20:23:44'),
(137, 'gregory@gmail.com', '$2y$10$sAURF6LVhcLzOEZPjRgC5utOYz0jr/9Wheni9879Fn0xWjKtjJwne', 'greg_123', '2025-11-21 14:28:36', 'uploads/avatars/avatar_69207a22dcdb8.jpg', '2025-11-24 17:01:03'),
(140, 'cortz@gmail.com', '$2y$10$ln4/sRno8.ZDPOjeORdZhuF0dt2xo3a97Qhr6LIls5VDxeoZ7CSyG', 'cortez', '2025-11-22 07:30:45', '/placeholder.svg?height=120&width=120', NULL),
(141, 'jane@gmail.com', '$2y$10$iKzODUFAPLVpm23yQXV2Muy.BaDld71wOlj1k6nXU31b1gXDzG5Ee', 'jane marie paredes', '2025-11-22 07:44:19', '/placeholder.svg?height=120&width=120', NULL),
(145, 'agular@gmail.com', '$2y$10$9qOShxbRFeg8Zi0p0C3YRuJHgz5Sry8NaM8OMHsCglNh5rX/PCe62', 'aguilar', '2025-11-22 16:10:49', '/placeholder.svg?height=120&width=120', '2025-11-23 00:12:12'),
(147, 'chec@gmail.com', '$2y$10$xJ/PXUVksPnvKpKisUQnYOXQqILi6kDq6cLFQgUM/gJkUbLMqzvii', 'Checil', '2025-11-23 03:11:36', '/placeholder.svg?height=120&width=120', '2025-11-28 10:08:41'),
(157, 'sdisdi@gmail.com', '$2y$10$GbvLULZycJq1wv/fBoLkiOsxmGnS428/osHf09jvgakmefVUEWZM2', 'lol', '2025-11-23 05:04:16', '/placeholder.svg?height=120&width=120', NULL),
(161, 'natali@gmail.com', '$2y$10$/CBsXPr0fAqD9Om7nqRQFe6Qjn6CPn631LHZToLAy25eHv5kVkUme', 'Nathalia', '2025-11-24 02:22:09', '/placeholder.svg?height=120&width=120', '2025-11-24 10:23:57'),
(162, 'steohanie@gmail.com', '$2y$10$KqkyZbQNXCywbCJ5We/FFORUE6hPFw4P52QxOmOqfH3Yb7suBjhcu', 'Stephaine', '2025-11-24 02:26:47', '/placeholder.svg?height=120&width=120', '2025-11-25 05:38:09'),
(163, 'na2@gmail.com', '$2y$10$rfS8Cf2AeYmE9QOEiEMWbOep0hjYjaDm2nIyh8aLAhP2UX9sVbTNW', 'Jobe', '2025-11-24 02:32:18', '/placeholder.svg?height=120&width=120', '2025-11-24 11:38:28'),
(166, 'boknoy@gmail.com', '$2y$10$cYPyDqLiI.dCMcwaKGHVz.o0z8k.mgtQ/3ZConmaVZ5tF67xAbZl6', 'Boknoy', '2025-11-24 07:33:38', '/placeholder.svg?height=120&width=120', '2025-11-24 15:35:47'),
(167, 'ubaidahestradatoma@gmail.com', '$2y$10$P6S4SJPY4M3uNrYP9d6LdO2.7KVyXjkMXi1Txd9tMKbHYpIQ2w1O.', 'UBAIDAH', '2025-11-24 12:33:02', '/placeholder.svg?height=120&width=120', '2025-11-25 05:40:19'),
(168, 'gantalaoreyann0120@gmail.com', '$2y$10$NN40aH1dKZI20D0PeK7BJeMN8vzUC4cnQgIa/Iu0D9YebKG8WfA6e', 'Ann', '2025-11-25 01:42:42', '/placeholder.svg?height=120&width=120', '2025-11-25 11:57:52'),
(169, 'magdalesjannah@gmail.com', '$2y$10$VcuqF8bL5mG9UaCWur7x9.ASmXrC2o4vXKTQqDdwTYuIAczYt/ble', 'ahay', '2025-11-25 01:45:35', '/placeholder.svg?height=120&width=120', NULL),
(170, 'aljunmar08@gmail.com', '$2y$10$Ts3bi30r/VFCmiN8R1NmO.cBj/4FkkTbEUO6pXBtCpWT1HnmhDMEa', 'Aljunmar', '2025-11-25 10:44:33', '/placeholder.svg?height=120&width=120', '2025-11-25 19:36:33'),
(171, 'mololymoel@gmail.com', '$2y$10$/4J0OS5/JwIJR0Veq9kqp.zeqopfQ3DSBzX3nomGMjPj/.bRoN2Zy', 'Domax', '2025-11-26 01:29:39', '/placeholder.svg?height=120&width=120', '2025-11-27 21:51:04'),
(172, 'ginzales@gmil.com', '$2y$10$ju3x4.1.2NGGJXhINF2ot.Os3gpdh/Qyn.hvzrFicIpUvLv4x8y5a', 'Nelly gonzales', '2025-11-26 11:36:24', '/placeholder.svg?height=120&width=120', NULL),
(173, 'lebarnesliezel14@gmail.com', '$2y$10$HiXqKZpoFbevXyMbtSmhPu/c7qZCijXnI8kVurSCXS4eRd2EO.1hq', 'Liezel14', '2025-11-27 00:30:02', '/placeholder.svg?height=120&width=120', '2025-12-04 09:33:15'),
(174, 'mhayyawing7@gmail.com', '$2y$10$aDWv8GFDp1si2gMO24ByO.nDkIQilEj2O2qfj.N9blAM.8fLWHUNO', 'Kikat', '2025-11-27 13:19:45', '/placeholder.svg?height=120&width=120', '2025-11-27 21:28:56'),
(175, 'sarah.johnson@email.com', '$2y$10$X/m7prOb1/py7B8N8eXq7OWA93n6F5BlRp5g/9XhmdN1kQVefwZAS', 'adilo', '2025-11-28 01:20:44', '/placeholder.svg?height=120&width=120', NULL),
(177, 'fliepe@gmail.com', '$2y$10$LP6N9fVuW6aXCq.jnzvSJODMpvO8Y3J2Ehv8cpcPaVb6rrNwsqX4y', 'jsdj', '2025-11-28 02:04:49', '/placeholder.svg?height=120&width=120', '2025-11-28 10:06:28'),
(178, 'lolo@gmail.com', '$2y$10$9Ok27FQjUc48qEWqZvC3huFQX8oephbQcpaTXEbqMEjscqfefrnpe', 'loosfdjk', '2025-11-28 02:24:28', '/placeholder.svg?height=120&width=120', '2025-11-28 10:26:13'),
(179, 'janebunae@gmail.com', '$2y$10$UW2G0ZetqZbwN3VprKpMgODeaqg9Mxm.udNRMowk/0dppbUTfSmGq', 'jane bunal', '2025-11-28 02:38:28', '/placeholder.svg?height=120&width=120', '2025-12-01 18:51:47'),
(180, 'eduardo@gmail.com', '$2y$10$qOBOaF8fO4Gw6MsfPMYxQeW9hFkH.RwqE78vJKPk8zYVB7DZd.6g6', 'Eduardo', '2025-11-28 12:33:48', '/placeholder.svg?height=120&width=120', '2025-11-28 22:17:31'),
(182, 'martinse@gmail.com', '$2y$10$Fq9cNppxnuQHKtFFZfif9OxYvvOsi5c/gDfnfv2xzMc8DWFidKTz.', 'ana', '2025-11-28 13:54:21', 'uploads/avatars/avatar_6930f3b6a2667.png', '2025-12-04 10:36:29'),
(183, 'veronica@gmail.com', '$2y$10$Wfov75BJER2.d88HLjw/G.dfktA2R./3Z0yehUnSB.qteq43MwWv6', 'veronica', '2025-11-28 14:15:17', '/placeholder.svg?height=120&width=120', '2025-11-29 10:09:19'),
(184, 'fernando@gmail.com', '$2y$10$IdCtF2IQrAeRO/Q2KFO0o.daeIK6Kcv6p8QhBE9j08Z609EyRcK5O', 'sdks', '2025-11-28 14:21:36', '/placeholder.svg?height=120&width=120', '2025-11-29 17:35:32'),
(185, 'grabrel@gmail.com', '$2y$10$GsWN73JRxoCJh4iYiZxjhuPBunZQH.fRmxZlmxz0xarJOur1ZlXDG', 'gabrela', '2025-11-28 14:35:41', '/placeholder.svg?height=120&width=120', '2025-11-28 22:42:09'),
(186, 'pinead@gmail.com', '$2y$10$QOU2KH52d4OfUuVb2dpkB.bAnkXM/eNzW6iGlOJrRKDsjtux2zpVu', 'Pineades oivia', '2025-11-28 22:28:55', '/placeholder.svg?height=120&width=120', '2025-11-29 06:30:45'),
(187, 'dnaiel@gmail.com', '$2y$10$3MU6sqn3F8c6jSqD7XpwCOHpsMP1rXH0Ke15HP1ZJjGCbgkJ/nxCy', 'Lipang', '2025-11-28 22:34:40', '/placeholder.svg?height=120&width=120', '2026-01-20 15:32:25'),
(188, 'gago@gmail.com', '$2y$10$RWZ2aNGlrx3hGhGNC9xCo.jwdP/g5WO5KKzeNtg2YVmqvWPovlMjG', 'Jsjsjs', '2025-11-28 22:39:49', '/placeholder.svg?height=120&width=120', '2025-11-29 06:40:39'),
(190, 'jomar@gmail.com', '$2y$10$WVADlAyZcinh7IAH4d8ORO3cYA7yND4.1xofXf5A41LzPBJdVsn4.', 'osdksk', '2025-11-29 09:56:29', '/placeholder.svg?height=120&width=120', '2025-12-13 14:27:23'),
(191, 'edcel@gmail.com', '$2y$10$CL/WoUj./zhfuQcoSTf/juJnJAGbHLGZ8/PvSSmzU.Ozyez8sGzBq', 'dave', '2025-11-29 10:02:06', 'uploads/avatars/avatar_692f73e1b35ad.png', '2025-12-03 07:18:32'),
(196, 'kokoyins@gmail.com', '$2y$10$o1XNz.hQ/YBDWOoYGdvtNe4k5Iw47kqGuKNoiVK.c.jm6yVJGXeqK', 'kokoy', '2025-11-29 11:43:50', 'uploads/avatars/avatar_692b9b7c227b8.png', '2025-11-30 09:17:37'),
(200, 'dagol@gmail.com', '$2y$10$QTHdzIV4KZNk8b9l3x2qmOnx0HGjQEuJ9PqDapEcwNhdgEfSgoVQy', 'Sosks', '2025-11-29 12:27:16', '/placeholder.svg?height=120&width=120', '2025-11-30 07:17:17'),
(201, 'aratharold@gmail.com', '$2y$10$nkwU1XcVKsSUBFeUhM6SwuirvQYWc18pB1kyLm7Nr3upCuwdVHrE2', '@Roldy', '2025-11-29 13:07:39', '/placeholder.svg?height=120&width=120', '2025-11-30 08:47:29'),
(204, 'indo@gmail.com', '$2y$10$f1wSPEv0IEV.ZLXUiebmT.ZkIn5ds/cKD5ATC2N2mIHFbXIph1CRW', 'Hangol', '2025-11-30 01:44:39', 'uploads/avatars/avatar_692ba24dcc601.png', '2025-12-03 07:21:53'),
(205, 'toni@gmail.com', '$2y$10$yf/z6zV.c/5NwqacRwjk/eevG3Uyfn/E9x1Itueh2qZ//4ZRfl8wu', 'Katong toni', '2025-12-01 01:59:31', '/placeholder.svg?height=120&width=120', '2025-12-02 20:09:18'),
(206, 'johndoe@gmail.com', '$2y$10$U20virVctUMpMNBugxj.vuXMD8y.yMgZF2W6Seqb3fonyRHW70St6', 'Jhon doe', '2025-12-01 22:45:35', '/placeholder.svg?height=120&width=120', '2025-12-02 06:45:44'),
(208, 'benjie@gmail.com', '$2y$10$nWNtSBje/DSHIgJNpSR7iuidaSaUU9QCNN0EyeqYGc4n/p2LR3ese', '28283nsnsj', '2025-12-03 06:53:25', '/placeholder.svg?height=120&width=120', NULL),
(209, 'jhon_velzeces@gmail.com', '$2y$10$8SvGgfESxf4GGyG6zK4e9.Wm/9q1uZpvc.snjA02xz5LH2zRq.psO', 'jhon banggot', '2025-12-03 22:12:43', '/placeholder.svg?height=120&width=120', '2025-12-04 06:12:56'),
(210, 'vapencia@gmail.com', '$2y$10$545Mup.4NODtWf7DfCfEue3/SQw73XKjjlPHyjbYBq0lml9w30RyG', 'Valencia', '2025-12-04 01:16:16', '/placeholder.svg?height=120&width=120', '2025-12-04 09:18:29'),
(211, 'bonji@gmail.com', '$2y$10$q5..UqwJYRg3JpG3rYGtCOudOj8X4lgg5gGgogIvMciExvW2hytXm', 'Bonji agogo', '2025-12-04 01:25:39', '/placeholder.svg?height=120&width=120', '2025-12-04 09:25:55'),
(212, 'roni@gmail.com', '$2y$10$MImTfBhMaqt.gDcVDaGIsu/uhqHecgo1FcM4G2WBbRMvdnuZkRpb.', 'Roni kilat', '2025-12-04 01:29:48', '/placeholder.svg?height=120&width=120', '2025-12-04 09:29:57'),
(213, 'ryan@gmail.com', '$2y$10$xfISA9312w/8BxKlzzJTQ.Fd3NJ6XhT5Lb9MtlldShGyL.MpiTKT.', 'Ryan baklayo', '2025-12-04 01:39:11', '/placeholder.svg?height=120&width=120', '2026-01-11 18:22:53'),
(214, 'marygrace@gmail.com', '$2y$10$IZKQ.mvDzgYKXFzE2ypITOhTcKvouFLTBM8srZN2G4KK54C.jmJ8u', 'marygrace', '2025-12-04 02:29:23', '/placeholder.svg?height=120&width=120', '2025-12-04 10:29:39'),
(215, 'kier@gmail.com', '$2y$10$pLOoHOsjqoEQ6nzJbp6sjOSxaxSyzq/V1bUntwvxYp9yab74gjd/S', 'kier watashi wasta', '2025-12-04 06:44:46', 'uploads/avatars/avatar_69312e1a33964.png', '2025-12-04 14:45:01'),
(216, 'juradogwapo@gmail.com', '$2y$10$tAi5C8DqATuDja3igEgZ7uh9Dupek0cWdz6Mf.CSt7Z62aKpNIeHK', 'mjay', '2025-12-04 09:32:42', '/placeholder.svg?height=120&width=120', '2025-12-04 17:33:43');

-- --------------------------------------------------------

--
-- Table structure for table `user_credentials_plain`
--

CREATE TABLE `user_credentials_plain` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `gmail_account` varchar(255) NOT NULL,
  `password_plain` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_credentials_plain`
--

INSERT INTO `user_credentials_plain` (`id`, `user_id`, `gmail_account`, `password_plain`, `username`, `created_at`, `updated_at`) VALUES
(1, 121, 'santosmaria@gmail.com', 'maria123', 'maria', '2025-11-18 07:09:48', '2025-11-18 07:09:48'),
(2, 122, 'benjamine@gmail.com', 'papa123', 'benjamine', '2025-11-18 08:18:07', '2025-11-18 08:18:07'),
(3, 124, 'josephinina@gmail.com', 'joy1212', 'joy', '2025-11-18 08:28:46', '2025-11-18 08:28:46'),
(4, 125, 'joseph@gmail.com', 'joseph', 'joseph', '2025-11-18 08:38:26', '2025-11-18 08:38:26'),
(5, 126, 'velosogenda816@gmail.com', 'Akosidadax1', 'daxie', '2025-11-19 06:59:29', '2025-11-19 06:59:29'),
(6, 127, 'jamaicasalaosao@gmail.com', 'jamaicakem7', 'Maica22', '2025-11-19 07:00:09', '2025-11-19 07:00:09'),
(7, 128, 'carmeljoygamo03@gmail.com', 'Carmeljoy17', 'carmel', '2025-11-19 07:00:46', '2025-11-19 07:00:46'),
(8, 129, 'rheamaerepolidon10@gmail.com', 'rheamaerepolidon', 'Mia', '2025-11-19 07:01:01', '2025-11-19 07:01:01'),
(9, 130, 'marygracedagondon07@gmail.com', '102702', 'Mary Grace', '2025-11-19 07:10:36', '2025-11-19 07:10:36'),
(10, 131, 'cervantesnikkiann0@gmail.com', 'Cervantes123', 'Nikki', '2025-11-19 07:12:08', '2025-11-19 07:12:08'),
(11, 132, 'abreganabarbaramelicent@gmail.com', 'barbs123Mwuah', 'Barbs', '2025-11-19 07:34:10', '2025-11-19 07:34:10'),
(12, 133, 'donabellerangel@gmail.com', 'Dona_123!', 'Belle', '2025-11-19 07:44:29', '2025-11-19 07:44:29'),
(13, 134, 'guttirez@gmail.com', '@4934', 'dosf', '2025-11-21 00:57:20', '2025-11-21 00:57:20'),
(14, 135, 'lipangbenjoy41@gmail.com', 'admin12345', 'Admin', '2025-11-21 06:24:32', '2025-11-21 06:24:32'),
(15, 136, 'mea@gmail.com', 'melsia12@122', 'benjs', '2025-11-21 11:59:58', '2025-11-21 11:59:58'),
(16, 137, 'gregory@gmail.com', 'gregory123', 'greg_123', '2025-11-21 14:28:36', '2025-11-21 14:28:36'),
(19, 140, 'cortz@gmail.com', 'cortez', 'cortez', '2025-11-22 07:30:45', '2025-11-22 07:30:45'),
(20, 141, 'jane@gmail.com', 'admin12345', 'jane marie paredes', '2025-11-22 07:44:19', '2025-11-22 07:44:19'),
(23, 145, 'agular@gmail.com', 'aguilar', 'aguilar', '2025-11-22 16:10:49', '2025-11-22 16:10:49'),
(25, 147, 'chec@gmail.com', 'aguioar', 'Checil', '2025-11-23 03:11:36', '2025-11-23 03:11:36'),
(27, 157, 'sdisdi@gmail.com', 'befjSod32', 'lol', '2025-11-23 05:04:16', '2025-11-23 05:04:16'),
(31, 161, 'natali@gmail.com', 'natali123', 'Nathalia', '2025-11-24 02:22:09', '2025-11-24 02:22:09'),
(32, 162, 'steohanie@gmail.com', 'stemom123', 'Stephaine', '2025-11-24 02:26:47', '2025-11-24 02:26:47'),
(33, 163, 'na2@gmail.com', 'aoaow', 'Jobe', '2025-11-24 02:32:18', '2025-11-24 02:32:18'),
(36, 166, 'boknoy@gmail.com', 'ognolok123', 'Boknoy', '2025-11-24 07:33:38', '2025-11-24 07:33:38'),
(37, 167, 'ubaidahestradatoma@gmail.com', 'UbaidahToma', 'UBAIDAH', '2025-11-24 12:33:02', '2025-11-24 12:33:02'),
(38, 168, 'gantalaoreyann0120@gmail.com', '123', 'Ann', '2025-11-25 01:42:42', '2025-11-25 01:42:42'),
(39, 169, 'magdalesjannah@gmail.com', '123', 'ahay', '2025-11-25 01:45:35', '2025-11-25 01:45:35'),
(40, 170, 'aljunmar08@gmail.com', 'aljunmar0823:)', 'Aljunmar', '2025-11-25 10:44:33', '2025-11-25 10:44:33'),
(41, 171, 'mololymoel@gmail.com', 'hayaanmosila', 'Domax', '2025-11-26 01:29:39', '2025-11-26 01:29:39'),
(42, 172, 'ginzales@gmil.com', 'gobzales123', 'Nelly gonzales', '2025-11-26 11:36:24', '2025-11-26 11:36:24'),
(43, 173, 'lebarnesliezel14@gmail.com', 'liezel123', 'Liezel14', '2025-11-27 00:30:02', '2025-11-27 00:30:02'),
(44, 174, 'mhayyawing7@gmail.com', '@Ayeya004', 'Kikat', '2025-11-27 13:19:45', '2025-11-27 13:19:45'),
(45, 175, 'sarah.johnson@email.com', 'adiloy', 'adilo', '2025-11-28 01:20:44', '2025-11-28 01:20:44'),
(46, 177, 'fliepe@gmail.com', 'iwe9w49321i89', 'jsdj', '2025-11-28 02:04:49', '2025-11-28 02:04:49'),
(47, 178, 'lolo@gmail.com', 'bndjdf@123', 'loosfdjk', '2025-11-28 02:24:28', '2025-11-28 02:24:28'),
(48, 179, 'janebunae@gmail.com', 'jane1234', 'jane bunal', '2025-11-28 02:38:28', '2025-11-28 02:38:28'),
(49, 180, 'eduardo@gmail.com', 'eduardo12@11', 'Eduardo', '2025-11-28 12:33:48', '2025-11-28 12:33:48'),
(51, 182, 'martinse@gmail.com', 'ana232212', 'ana', '2025-11-28 13:54:21', '2025-11-28 13:54:21'),
(52, 183, 'veronica@gmail.com', 'vernoca', 'veronica', '2025-11-28 14:15:17', '2025-11-28 14:15:17'),
(53, 184, 'fernando@gmail.com', 'jsdsajd', 'sdks', '2025-11-28 14:21:36', '2025-11-28 14:21:36'),
(54, 185, 'grabrel@gmail.com', 'sdjsd', 'gabrela', '2025-11-28 14:35:41', '2025-11-28 14:35:41'),
(55, 186, 'pinead@gmail.com', 'p8nead1723', 'Pineades oivia', '2025-11-28 22:28:55', '2025-11-28 22:28:55'),
(56, 187, 'dnaiel@gmail.com', 'admin123admin123', 'Lipang', '2025-11-28 22:34:40', '2025-11-28 22:34:40'),
(57, 188, 'gago@gmail.com', 'uauaj', 'Jsjsjs', '2025-11-28 22:39:49', '2025-11-28 22:39:49'),
(59, 190, 'jomar@gmail.com', '23244', 'osdksk', '2025-11-29 09:56:29', '2025-11-29 09:56:29'),
(60, 191, 'edcel@gmail.com', 'edcel', 'dave', '2025-11-29 10:02:06', '2025-11-29 10:02:06'),
(65, 196, 'kokoy@gmail.com', 'jfdjfjd', 'kokoy', '2025-11-29 11:43:50', '2025-11-29 11:43:50'),
(66, 200, 'dagol@gmail.com', 'benjoy1914', 'Sosks', '2025-11-29 12:27:16', '2025-11-29 12:27:16'),
(67, 201, 'aratharold@gmail.com', 'HUSBUNCH 1995', '@Roldy', '2025-11-29 13:07:39', '2025-11-29 13:07:39'),
(70, 204, 'indo@gmail.com', 'ksdsd', 'ksdksdk', '2025-11-30 01:44:39', '2025-11-30 01:44:39'),
(71, 205, 'toni@gmail.com', 'toni', 'Katong toni', '2025-12-01 01:59:31', '2025-12-01 01:59:31'),
(72, 206, 'johndoe@gmail.com', 'john123', 'Jhon doe', '2025-12-01 22:45:35', '2025-12-01 22:45:35'),
(74, 208, 'benjie@gmail.com', 'benjie', '28283nsnsj', '2025-12-03 06:53:25', '2025-12-03 06:53:25'),
(75, 209, 'jhon_velzeces@gmail.com', 'jhon123djsd', 'jhon banggot', '2025-12-03 22:12:43', '2025-12-03 22:12:43'),
(76, 210, 'vapencia@gmail.com', 'valencia123', 'Valencia', '2025-12-04 01:16:16', '2025-12-04 01:16:16'),
(77, 211, 'bonji@gmail.com', 'bonji123', 'Bonji agogo', '2025-12-04 01:25:39', '2025-12-04 01:25:39'),
(78, 212, 'roni@gmail.com', 'roni', 'Roni kilat', '2025-12-04 01:29:48', '2025-12-04 01:29:48'),
(79, 213, 'ryan@gmail.com', 'ryan123vaklayo', 'Ryan baklayo', '2025-12-04 01:39:11', '2025-12-04 01:39:11'),
(80, 214, 'marygrace@gmail.com', 'marygrace@11', 'marygrace', '2025-12-04 02:29:23', '2025-12-04 02:29:23'),
(81, 215, 'kier@gmail.com', 'kier123', 'kier watashi', '2025-12-04 06:44:46', '2025-12-04 06:44:46'),
(82, 216, 'juradogwapo@gmail.com', 'mj12345', 'mjay', '2025-12-04 09:32:42', '2025-12-04 09:32:42');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `session_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `login_time` datetime NOT NULL,
  `logout_time` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `session_duration` int(11) DEFAULT NULL COMMENT 'Duration in seconds',
  `is_active` tinyint(1) DEFAULT 1 COMMENT 'Whether session is currently active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`session_id`, `user_id`, `login_time`, `logout_time`, `ip_address`, `user_agent`, `session_duration`, `is_active`) VALUES
(48, 114, '2025-11-14 16:38:37', '2025-11-14 17:04:57', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 1580, 1),
(49, 114, '2025-11-14 17:24:33', '2025-11-14 17:24:55', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 22, 1),
(50, 114, '2025-11-14 17:25:06', '2025-11-14 17:26:12', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 66, 1),
(53, 118, '2025-11-16 13:08:37', '2025-11-16 13:10:08', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 91, 1),
(58, 120, '2025-11-18 03:44:36', '2025-11-18 03:45:00', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 24, 1),
(59, 121, '2025-11-18 08:11:10', '2025-11-18 08:43:48', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 1958, 1),
(60, 122, '2025-11-18 09:20:09', '2025-11-18 09:20:26', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 17, 1),
(61, 124, '2025-11-18 09:30:01', '2025-11-18 09:31:44', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 103, 1),
(62, 125, '2025-11-18 09:43:31', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(63, 127, '2025-11-19 08:53:44', '2025-11-19 08:54:09', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 25, 1),
(64, 130, '2025-11-19 12:15:31', NULL, '10.0.1.27', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(65, 132, '2025-11-19 12:17:13', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(66, 132, '2025-11-20 08:06:41', NULL, '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(67, 130, '2025-11-20 17:53:07', '2025-11-20 18:03:59', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 652, 1),
(68, 131, '2025-11-20 18:04:31', '2025-11-20 18:06:09', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 98, 1),
(69, 133, '2025-11-20 18:08:47', '2025-11-20 18:10:06', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 79, 1),
(70, 133, '2025-11-20 18:10:16', '2025-11-20 18:10:23', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 7, 1),
(71, 133, '2025-11-20 18:29:38', '2025-11-20 18:51:14', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 1296, 1),
(72, 133, '2025-11-20 19:00:09', '2025-11-20 19:00:20', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 11, 1),
(73, 133, '2025-11-20 19:22:19', '2025-11-20 19:22:32', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 13, 1),
(74, 133, '2025-11-21 08:42:40', NULL, '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', NULL, 1),
(75, 134, '2025-11-21 08:58:04', '2025-11-21 08:58:35', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 31, 1),
(76, 134, '2025-11-21 08:59:21', '2025-11-21 09:00:34', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 73, 1),
(77, 135, '2025-11-21 14:29:45', '2025-11-21 14:30:34', '64.226.56.117', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 49, 1),
(78, 135, '2025-11-21 14:30:44', '2025-11-21 14:31:05', '64.226.56.117', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 21, 1),
(79, 136, '2025-11-21 20:02:27', '2025-11-21 20:13:31', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 664, 1),
(80, 136, '2025-11-21 20:02:29', NULL, '49.149.83.73', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(81, 136, '2025-11-21 20:23:44', '2025-11-21 20:25:23', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 99, 1),
(82, 133, '2025-11-21 21:11:14', '2025-11-21 21:11:23', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 9, 1),
(83, 137, '2025-11-21 22:29:02', '2025-11-21 22:56:55', '49.148.115.55', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 1673, 1),
(84, 137, '2025-11-21 22:36:47', NULL, '49.149.83.73', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(85, 137, '2025-11-21 22:37:26', '2025-11-21 22:39:35', '49.149.83.73', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 129, 1),
(86, 137, '2025-11-21 22:57:20', NULL, '49.148.115.55', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', NULL, 1),
(87, 135, '2025-11-22 09:01:47', '2025-11-22 09:01:59', '64.226.57.164', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 12, 1),
(88, 137, '2025-11-22 09:37:50', '2025-11-22 10:33:56', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 3366, 1),
(89, 134, '2025-11-22 10:34:10', '2025-11-22 10:34:50', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 40, 1),
(90, 134, '2025-11-22 10:35:04', '2025-11-22 10:35:34', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 30, 1),
(95, 130, '2025-11-22 20:50:37', '2025-11-22 20:53:12', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 155, 1),
(96, 135, '2025-11-22 22:39:58', '2025-11-22 23:05:38', '110.54.206.105', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 1540, 1),
(98, 145, '2025-11-23 00:12:12', NULL, '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(104, 161, '2025-11-24 10:23:57', '2025-11-24 10:24:28', '64.226.57.207', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 31, 1),
(106, 162, '2025-11-24 10:27:02', '2025-11-24 10:29:41', '64.226.57.207', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 159, 1),
(108, 163, '2025-11-24 10:33:12', NULL, '64.226.57.207', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(109, 163, '2025-11-24 10:57:36', NULL, '64.226.57.207', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(110, 163, '2025-11-24 10:58:22', NULL, '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(111, 163, '2025-11-24 10:58:53', NULL, '64.226.57.207', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(113, 163, '2025-11-24 11:38:28', NULL, '64.226.60.49', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(115, 122, '2025-11-24 12:39:49', '2025-11-24 12:40:04', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 15, 1),
(116, 122, '2025-11-24 12:40:58', '2025-11-24 12:41:04', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 6, 1),
(120, 166, '2025-11-24 15:35:47', '2025-11-24 16:55:58', '64.226.57.240', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 4811, 1),
(121, 137, '2025-11-24 17:01:03', '2025-11-24 17:01:43', '180.190.44.211', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 40, 1),
(122, 129, '2025-11-24 18:08:05', '2025-11-24 18:13:21', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 316, 1),
(123, 162, '2025-11-24 18:20:14', '2025-11-24 18:40:33', '49.149.83.73', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 1219, 1),
(125, 167, '2025-11-24 20:36:25', NULL, '110.54.225.12', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/29.0 Chrome/136.0.0.0 Mobile Safari/537.36', NULL, 1),
(126, 162, '2025-11-25 05:38:09', '2025-11-25 05:38:26', '180.190.45.23', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 17, 1),
(127, 167, '2025-11-25 05:40:19', '2025-11-25 05:42:15', '180.190.45.23', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 116, 1),
(128, 168, '2025-11-25 11:57:52', '2025-11-25 11:58:20', '180.190.47.128', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 28, 1),
(129, 122, '2025-11-25 16:05:47', '2025-11-25 16:33:42', '180.195.158.154', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 1675, 1),
(130, 122, '2025-11-25 16:44:25', NULL, '180.195.158.154', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(131, 128, '2025-11-25 17:17:01', NULL, '180.195.158.154', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(132, 122, '2025-11-25 17:34:05', '2025-11-25 17:34:36', '180.190.45.8', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 31, 1),
(133, 170, '2025-11-25 19:36:33', '2025-11-25 19:37:28', '180.190.46.231', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 55, 1),
(134, 171, '2025-11-26 15:53:22', NULL, '180.190.46.122', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(135, 129, '2025-11-26 19:26:15', '2025-11-26 19:27:04', '64.226.58.13', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 49, 1),
(136, 173, '2025-11-27 08:45:51', '2025-11-27 08:48:07', '64.226.56.43', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 136, 1),
(137, 174, '2025-11-27 21:26:04', '2025-11-27 21:26:46', '64.226.59.179', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 42, 1),
(138, 174, '2025-11-27 21:28:56', NULL, '64.226.59.179', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', NULL, 1),
(139, 171, '2025-11-27 21:51:04', '2025-11-27 21:51:38', '64.226.59.62', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 34, 1),
(140, 177, '2025-11-28 10:06:28', '2025-11-28 10:08:23', '180.194.4.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 115, 1),
(141, 147, '2025-11-28 10:08:41', '2025-11-28 10:12:22', '180.194.4.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 221, 1),
(142, 178, '2025-11-28 10:26:13', '2025-11-28 10:28:17', '180.194.4.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 124, 1),
(143, 179, '2025-11-28 10:39:12', '2025-11-28 10:39:33', '180.194.4.117', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 21, 1),
(144, 180, '2025-11-28 22:17:31', '2025-11-28 22:19:37', '180.194.18.172', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 126, 1),
(145, 184, '2025-11-28 22:21:54', '2025-11-28 22:24:08', '180.194.18.172', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 134, 1),
(146, 185, '2025-11-28 22:42:09', '2025-11-28 22:43:04', '64.226.61.34', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 55, 1),
(147, 186, '2025-11-29 06:29:43', '2025-11-29 06:33:14', '64.226.58.112', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 211, 1),
(148, 186, '2025-11-29 06:30:45', '2025-11-29 06:31:32', '180.194.18.172', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 47, 1),
(149, 187, '2025-11-29 06:35:21', '2025-11-29 06:38:36', '64.226.57.25', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 195, 1),
(150, 130, '2025-11-29 06:36:36', NULL, '180.194.18.172', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(151, 188, '2025-11-29 06:40:39', '2025-11-29 06:41:04', '64.226.57.25', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 25, 1),
(154, 183, '2025-11-29 10:09:19', '2025-11-29 10:09:49', '64.226.58.137', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 30, 1),
(156, 184, '2025-11-29 17:35:32', '2025-11-29 17:45:45', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 613, 1),
(158, 190, '2025-11-29 17:57:01', '2025-11-29 17:58:40', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 99, 1),
(159, 191, '2025-11-29 18:02:55', NULL, '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(163, 196, '2025-11-29 19:44:17', NULL, '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(164, 196, '2025-11-29 19:45:37', '2025-11-29 19:46:13', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 36, 1),
(165, 200, '2025-11-29 20:27:36', '2025-11-29 20:29:02', '110.54.202.189', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 86, 1),
(166, 200, '2025-11-30 07:17:17', '2025-11-30 07:17:58', '49.149.80.189', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 41, 1),
(167, 201, '2025-11-30 08:47:29', '2025-11-30 08:48:37', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 68, 1),
(168, 196, '2025-11-30 08:50:49', NULL, '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(170, 196, '2025-11-30 09:17:37', NULL, '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(172, 204, '2025-11-30 09:45:22', '2025-11-30 09:54:18', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 536, 1),
(173, 204, '2025-11-30 09:54:48', '2025-11-30 09:57:02', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 134, 1),
(174, 133, '2025-11-30 10:01:05', '2025-11-30 10:01:18', '49.149.80.189', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 13, 1),
(175, 204, '2025-11-30 20:09:19', '2025-11-30 20:09:56', '110.54.227.208', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 37, 1),
(176, 205, '2025-12-01 10:01:59', '2025-12-01 10:02:33', '110.54.227.44', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 34, 1),
(177, 179, '2025-12-01 18:51:47', '2025-12-01 18:53:39', '180.194.31.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 112, 1),
(179, 206, '2025-12-02 06:45:44', '2025-12-02 06:46:42', '180.194.31.105', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 58, 1),
(183, 205, '2025-12-02 20:09:15', NULL, '61.245.121.177', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(184, 205, '2025-12-02 20:09:18', NULL, '61.245.121.183', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', NULL, 1),
(185, 191, '2025-12-03 07:18:32', '2025-12-03 07:21:05', '180.195.157.65', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 153, 1),
(186, 204, '2025-12-03 07:21:53', '2025-12-03 08:05:44', '180.195.157.65', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 2631, 1),
(187, 209, '2025-12-04 06:12:56', NULL, '180.195.157.65', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', NULL, 1),
(188, 210, '2025-12-04 09:18:29', '2025-12-04 09:20:39', '180.195.157.65', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 130, 1),
(189, 211, '2025-12-04 09:25:55', '2025-12-04 09:27:38', '180.195.157.65', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 103, 1),
(190, 212, '2025-12-04 09:29:57', '2025-12-04 09:30:25', '180.195.157.65', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 28, 1),
(191, 173, '2025-12-04 09:33:15', '2025-12-04 09:35:47', '180.195.157.65', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 152, 1),
(192, 213, '2025-12-04 09:39:23', '2025-12-04 09:41:20', '180.195.157.65', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', 117, 1),
(193, 214, '2025-12-04 10:29:39', '2025-12-04 10:31:35', '180.195.157.65', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 116, 1),
(194, 182, '2025-12-04 10:36:29', '2025-12-04 10:36:45', '180.195.157.65', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 16, 1),
(195, 215, '2025-12-04 14:45:01', '2025-12-04 14:45:57', '110.54.203.239', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0', 56, 1),
(196, 216, '2025-12-04 17:33:43', '2025-12-04 17:34:12', '58.69.124.229', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 29, 1),
(197, 190, '2025-12-13 14:27:23', '2025-12-13 14:27:28', '180.195.149.113', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:146.0) Gecko/20100101 Firefox/146.0', 5, 1),
(198, 213, '2026-01-11 18:22:52', NULL, '110.54.226.70', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36', NULL, 1),
(199, 213, '2026-01-11 18:22:53', NULL, '110.54.226.70', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36', NULL, 1),
(200, 187, '2026-01-20 15:32:25', '2026-01-20 15:33:41', '175.176.84.230', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 76, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_profile_picture` (`profile_picture`);

--
-- Indexes for table `deleted_suggestions`
--
ALTER TABLE `deleted_suggestions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_deletion` (`course`,`suggestion`(500));

--
-- Indexes for table `educational_background`
--
ALTER TABLE `educational_background`
  ADD PRIMARY KEY (`education_id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `uq_educational_background_user_id` (`user_id`),
  ADD KEY `idx_course_search` (`course`);

--
-- Indexes for table `employment_info`
--
ALTER TABLE `employment_info`
  ADD PRIMARY KEY (`employment_id`),
  ADD UNIQUE KEY `uq_employment_info_user_id` (`user_id`),
  ADD KEY `idx_employment_status` (`employment_status`),
  ADD KEY `idx_work_location` (`work_location`);

--
-- Indexes for table `further_studies_info`
--
ALTER TABLE `further_studies_info`
  ADD PRIMARY KEY (`further_study_id`),
  ADD UNIQUE KEY `uq_further_studies_info_user_id` (`user_id`);

--
-- Indexes for table `personal_info`
--
ALTER TABLE `personal_info`
  ADD PRIMARY KEY (`personal_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `email_address` (`email_address`);

--
-- Indexes for table `professional_licensure`
--
ALTER TABLE `professional_licensure`
  ADD PRIMARY KEY (`licensure_id`),
  ADD UNIQUE KEY `uq_professional_licensure_user_id` (`user_id`);

--
-- Indexes for table `program_feedback`
--
ALTER TABLE `program_feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD UNIQUE KEY `uq_program_feedback_user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `gmail_account` (`gmail_account`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_credentials_plain`
--
ALTER TABLE `user_credentials_plain`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_login_time` (`login_time`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `alumni`
--
ALTER TABLE `alumni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deleted_suggestions`
--
ALTER TABLE `deleted_suggestions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `educational_background`
--
ALTER TABLE `educational_background`
  MODIFY `education_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=184;

--
-- AUTO_INCREMENT for table `employment_info`
--
ALTER TABLE `employment_info`
  MODIFY `employment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `further_studies_info`
--
ALTER TABLE `further_studies_info`
  MODIFY `further_study_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `personal_info`
--
ALTER TABLE `personal_info`
  MODIFY `personal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=193;

--
-- AUTO_INCREMENT for table `professional_licensure`
--
ALTER TABLE `professional_licensure`
  MODIFY `licensure_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=174;

--
-- AUTO_INCREMENT for table `program_feedback`
--
ALTER TABLE `program_feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=174;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=217;

--
-- AUTO_INCREMENT for table `user_credentials_plain`
--
ALTER TABLE `user_credentials_plain`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=201;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `educational_background`
--
ALTER TABLE `educational_background`
  ADD CONSTRAINT `educational_background_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `employment_info`
--
ALTER TABLE `employment_info`
  ADD CONSTRAINT `employment_info_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `further_studies_info`
--
ALTER TABLE `further_studies_info`
  ADD CONSTRAINT `further_studies_info_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `personal_info`
--
ALTER TABLE `personal_info`
  ADD CONSTRAINT `personal_info_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `professional_licensure`
--
ALTER TABLE `professional_licensure`
  ADD CONSTRAINT `professional_licensure_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `program_feedback`
--
ALTER TABLE `program_feedback`
  ADD CONSTRAINT `program_feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_credentials_plain`
--
ALTER TABLE `user_credentials_plain`
  ADD CONSTRAINT `fk_user_credentials_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `fk_user_sessions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
