-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 06, 2026 at 04:13 PM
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
-- Database: `capstone`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES
(3, 'adminlosbaños@gmail.com', '$2y$10$1PviqzDLIVmaKSYrP4vtqOtQ13zkDb7c7mzhfRd0UtatFcV2cv9vO', '2025-03-15 14:12:47');

-- --------------------------------------------------------

--
-- Table structure for table `admin_actions`
--

CREATE TABLE `admin_actions` (
  `id` int(11) NOT NULL,
  `admin_username` varchar(255) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `action_date` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_earnings`
--

CREATE TABLE `admin_earnings` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `commission_amount` decimal(10,2) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `reference_number` varchar(50) NOT NULL,
  `transaction_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_username` varchar(255) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) NOT NULL,
  `target_id` int(11) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_recommendations`
--

CREATE TABLE `ai_recommendations` (
  `id` int(11) NOT NULL,
  `review_id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `requires_upskilling` tinyint(1) DEFAULT 0,
  `recommendation` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_recommendations`
--

INSERT INTO `ai_recommendations` (`id`, `review_id`, `worker_id`, `requires_upskilling`, `recommendation`, `created_at`) VALUES
(5, 1, 59, 0, '✅ Great job! No additional training needed. Keep up the excellent work!', '2025-11-14 07:40:38'),
(7, 43, 46, 1, '🎓 AI-Recommended Training Programs:\n\n1. Professional Conduct and Ethics Training\n2. Customer Service Excellence\n3. Workplace Behavior Development', '2025-11-14 07:45:18'),
(9, 45, 46, 1, '🎓 AI-Recommended Training Programs:\n\n1. Time Management for Service Professionals\n2. Efficient Job Planning and Scheduling\n3. Client Communication on Timelines\n4. Professional Worksite Management\n5. Cleanliness and Organization Standards', '2025-11-14 07:59:53'),
(14, 50, 46, 1, '🎓 AI-Recommended Training Programs:\n\n1. Professional Worksite Management\n2. Cleanliness and Organization Standards\n3. Post-Job Cleanup Procedures\n4. Effective Client Communication\n5. Professional Updates and Reporting', '2025-11-14 08:13:16');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `account_type` enum('client','worker') NOT NULL,
  `sender_type` enum('client','worker') NOT NULL,
  `receiver_type` enum('client','worker') NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `sender_id`, `receiver_id`, `message`, `account_type`, `sender_type`, `receiver_type`, `created_at`) VALUES
(1, 47, 14, 'hello po', 'client', 'worker', 'client', '2025-11-01 18:40:50'),
(2, 59, 8, 'pakyu', 'client', 'worker', 'client', '2025-11-06 14:04:12'),
(3, 59, 8, 'AHAHAHAHAHAHAHAHA', 'client', 'worker', 'client', '2025-11-06 14:04:19');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `barangay` varchar(255) NOT NULL,
  `begy` varchar(100) NOT NULL,
  `contact_num` varchar(15) NOT NULL,
  `picture` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `residential_address` varchar(255) NOT NULL,
  `exact_map_location` text DEFAULT NULL,
  `id_picture` varchar(255) DEFAULT NULL,
  `barangay_clearance` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `birth_certificate` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `points` int(11) DEFAULT 100,
  `last_reset` date DEFAULT curdate(),
  `is_blacklisted` tinyint(1) DEFAULT 0,
  `blacklist_reason` text DEFAULT NULL,
  `blacklist_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `username`, `email`, `password`, `full_name`, `barangay`, `begy`, `contact_num`, `picture`, `created_at`, `residential_address`, `exact_map_location`, `id_picture`, `barangay_clearance`, `age`, `date_of_birth`, `gender`, `birth_certificate`, `status`, `points`, `last_reset`, `is_blacklisted`, `blacklist_reason`, `blacklist_date`) VALUES
(1, '', 'test@example.com', '123456', 'Test Client', '', '', '', '', '2025-11-13 15:22:34', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', 100, '2025-11-13', 0, NULL, NULL),
(8, 'juliusdonguines2018@gmail.com', '', '$2y$10$g/GGxgvQVaPO59WjyDSSe.BmlPPrWw2FwqCzXZVsj.m3B8piuxLO.', 'Donguines Julius', '', 'Bougain', '09166923071', '1763396017_download (2).jpg', '2025-04-13 10:12:09', 'blk 10 lot 48, ambisyon street', NULL, '1763396032_id_390c72ba-fae9-4abc-83f4-bdd8779ca640.jpg', '1763396032_barangay_390c72ba-fae9-4abc-83f4-bdd8779ca640.jpg', 22, '2003-09-21', 'Male', '1763396032_birth_390c72ba-fae9-4abc-83f4-bdd8779ca640.jpg', 'approved', 80, '2025-10-30', 0, NULL, NULL),
(14, 'iamkristine233@gmail.com', '', '$2y$10$EAZYbS.x85Iefh9K0TlQhOMtI9naaXqNZQI2lmwf9B1bO2Vbp36Bm', 'Kristine Magpantay ', '', 'Tuntungin', '09649956549', '1761813601_1000002234.jpg', '2025-10-28 06:06:25', 'P3 tuntungin putho, los banos, laguna', NULL, '1761829982_id_1000006011.jpg', '1761829982_barangay_1000006011.jpg', 22, '2002-11-12', 'Female', NULL, 'rejected', 100, '2025-10-28', 0, NULL, NULL),
(15, 'Lanaoerwin78@gmail.com', '', '$2y$10$rVed.3GpTBXYPrUgYqmBe.JYj9Ea3mrw4zobEc3lWytDA9KS9dj0O', 'Erwin Lanao ', '', 'Tuntungin ', '09618428280', 'picture_1761632925_7842.jpg', '2025-10-28 06:28:45', 'P3 tuntungin putho, los banos, laguna', NULL, 'id_1761632925_7842.jpg', '1761633076_barangay_1000005982.jpg', 47, '1978-07-29', 'Male', NULL, 'approved', 100, '2025-10-28', 0, NULL, NULL),
(17, 'lapitanmarkrussel@gmail.com', '', '$2y$10$DViMilYOTpzniuzIo63GT.hLqfXSlncWw0/m.0j9HCe6zgDSDiIVS', 'Mark', '', 'Bayog', '09393704335', 'picture_1761637896_1654.jpg', '2025-10-28 07:51:36', 'Silangan St. Bayog, Los Baños, Laguna', NULL, 'id_1761637896_1654.jpg', 'clearance_1761637896_1654.jpg', 0, '1998-12-03', 'Male', NULL, 'approved', 100, '2025-10-28', 0, NULL, NULL),
(18, 'reyjoseph.alas.alcantara.0518@gmail.com', '', '$2y$10$vw/pVSrwP9Yby.Tz9H.DRetSygRVmQt2FYOThGwwfxN50kHQkpppy', 'Rey Joseph Alcantara', '', 'Putho Tuntungin', '09150643279', 'picture_1761638605_8417.jpg', '2025-10-28 08:03:25', '2158 Purok 3 Brgy. Tuntungin Putho', NULL, 'id_1761638605_8417.jpg', 'clearance_1761638605_8417.jpg', 23, '2002-05-18', 'Male', NULL, 'approved', 100, '2025-10-28', 0, NULL, NULL),
(19, 'marilynbenavidez88@gmail.com', '', '$2y$10$N1Lc5RrOt4bEcTIsdNCmEuBRt.X1fLAFzjuGUu9Cd06c378s2W5Ny', 'Marilyn', '', 'Mayondon', '09605221343', 'picture_1761723759_4024.png', '2025-10-29 07:42:39', 'Rob 4 bernardo village mayondo', NULL, 'id_1761723759_4024.jpg', 'clearance_1761723759_4024.jpg', 66, '1959-08-10', 'Female', NULL, 'approved', 100, '2025-10-29', 0, NULL, NULL),
(20, 'Mikkalopezmundin@gmail.com', '', '$2y$10$C4.z.G81dA9LH314n0rmO.xBNLFynU6daw7plqTyXMfLsyra61MQ6', 'Mikkalopezmundin', '', 'San Antonio ', '09632329955', 'picture_1761881848_3175.jpeg', '2025-10-31 03:37:28', 'San Antonio los banos laguna', NULL, 'id_1761881848_3175.jpeg', 'clearance_1761881848_3175.jpeg', 22, '2002-12-29', 'Female', NULL, 'approved', 100, '2025-10-31', 0, NULL, NULL),
(21, 'charlesdevera0409@gmail.com', '', '$2y$10$frujQPISD8M7hX/uJ8nt8.LTUU8mGZUXbpYZxEPZX0oBIhqPEJeK.', 'Charles De Vera', '', 'Timugan', '09665574751', 'picture_1761884142_3258.jpeg', '2025-10-31 04:15:42', 'Timugan Los Baños', NULL, 'id_1761884142_3258.jpeg', 'clearance_1761884142_3258.jpeg', 23, '2002-04-30', 'Male', NULL, 'approved', 100, '2025-10-31', 0, NULL, NULL),
(22, 'wc576008@gmail.com', '', '$2y$10$iXV9WKQnX5NvTlkcx.ZviuWevbP3Xirr16G82SjBvCkdy09B4W.Hi', 'Warren Nerier Castillo ', '', 'Timugan', '09958412040', 'picture_1761884929_2298.jpg', '2025-10-31 04:28:49', 'Timugan Los Baños', NULL, 'id_1761884929_2298.jpg', 'clearance_1761884929_2298.jpg', 25, '1999-12-06', 'Male', NULL, 'approved', 100, '2025-10-31', 0, NULL, NULL),
(23, 'meltranjhonrick13@gmail.com', '', '$2y$10$qwHUNO1sJxlUQ8noT92bt.wveJ8GjhYUBpo/XObI4VUhFVSeT7TK6', 'Jhon-Rick Meltran', '', 'Anos', '09948140980', 'picture_1761901941_4171.jpeg', '2025-10-31 09:12:21', '1234, Anos, Los Baños, Laguna', NULL, 'id_1761901941_4171.jpeg', 'clearance_1761901941_4171.jpeg', 22, '2003-10-31', 'Male', NULL, 'approved', 100, '2025-10-31', 0, NULL, NULL),
(24, 'kyla.jenner12@gmail.com', '', '$2y$10$ABZsD5.jG0ie/pK9i43XUeCNW1r7L/OsznSrWB9j6ZQFP2RrNxzd6', 'Kyla Montalla', '', 'Anos', '09166894122', 'picture_1761922284_2774.jpeg', '2025-10-31 14:51:24', 'LosBaños Laguna', NULL, 'id_1761922284_2774.jpg', 'clearance_1761922284_2774.jpg', 21, '2003-11-09', 'Female', NULL, 'approved', 100, '2025-10-31', 0, NULL, NULL),
(25, 'jonalynguerra@04@gmail.com', '', '$2y$10$uBsue6I34In8jy9HnkJ2ZuPteq4TEKyxZ63Lhq8wiJtqhGU7ldBu6', 'Jonalyn D. Guerra', '', 'Tuntungin Putho Los Baños Laguna ', '09635081301', '1761992461_b0351dc8-e1bc-4f0b-9cb9-8bb16142aec5.jfif', '2025-11-01 09:47:59', '2225, Purok 3, Tuntungin Putho, Los baños Laguna ', NULL, '1761992461_id_7e17e728-83f6-4823-94ff-1a1383955cdb.jfif', '1761992482_barangay_7e17e728-83f6-4823-94ff-1a1383955cdb.jfif', 21, '2004-10-08', 'Female', NULL, 'approved', 100, '2025-11-01', 0, NULL, NULL),
(26, '@sonnycarreon2932', '', '$2y$10$9FuNTPyGOlAlrPXzKCdcT.2iCESL98EvXEdklCeGWaqeAxHjx0e5.', 'Lodilyn amparado carreon ', '', 'Tuntungin Putho', '09304405280', 'picture_1761994122_3095.jpg', '2025-11-01 10:48:42', 'Sta Lucia pampanga', NULL, 'id_1761994122_3095.jpg', 'clearance_1761994122_3095.jpg', 33, '1992-05-10', 'Female', NULL, 'approved', 100, '2025-11-01', 0, NULL, NULL),
(27, 'kathleenangeles593@gmail.com ', '', '$2y$10$41QAhocisZn.7Sx4i6k.3.EoBRZqWqVEK/RtuJ0kEDaTtdUwTf2SW', 'Kathleen', '', 'Anos, Los Baños Laguna', '09558060632 ', 'picture_1762141367_4943.jpg', '2025-11-03 03:42:47', 'Los Baños Laguna', NULL, 'id_1762141367_4943.jpg', 'clearance_1762141367_4943.jpg', 21, '2003-12-30', 'Female', NULL, 'approved', 100, '2025-11-03', 0, NULL, NULL),
(28, 'peejaypregonero@gmail.com', '', '$2y$10$QUJmU08HddRRjXCgrj/AnOnpt3oeLWGGTLvdRD72t/HPa.oWQvcbu', 'Peejay Pregonero', '', 'Barangay Tadlac Los Baños Laguna', '09386235372', 'picture_1762141654_4892.jpg', '2025-11-03 03:47:34', '354 Baranagay Tadlac Los Baños Laguna', NULL, 'id_1762141654_4892.jpg', 'clearance_1762141654_4892.jpg', 22, '2003-09-04', 'Male', NULL, 'approved', 100, '2025-11-03', 0, NULL, NULL),
(29, 'ordizjhon7@gmail.com', '', '$2y$10$WrafVbgWEXvCACDjqNxsZeVQMb9qCySfyUq3icrOEUrCxWQ5uUiIS', 'Jhon Paul aim Magaso', '', 'Mayondon ', '09517139692', 'picture_1762176370_6007.jpg', '2025-11-03 13:26:10', 'villa Adelina ', NULL, 'id_1762176370_6007.jpg', 'clearance_1762176370_6007.jpg', 23, '2001-12-04', 'Male', NULL, 'approved', 100, '2025-11-03', 0, NULL, NULL),
(30, 'axelrossb@gmail.com', '', '$2y$10$VDwlKeIHrQH3yLZgIz79TuNCmOOlOf2kiG4EwIxRKhusFW1R6K.Ni', 'Axel Ross Bolima', '', 'San Antonio', '09511394305', 'picture_1762234389_6939.jpg', '2025-11-04 05:33:09', 'San Antonio Los Banos Laguna', NULL, 'id_1762234389_6939.jpg', 'clearance_1762234389_6939.jpg', 21, '2004-08-19', 'Male', NULL, 'approved', 100, '2025-11-04', 0, NULL, NULL),
(31, 'trinaaruta15@gmail.com', '', '$2y$10$4LW6QErBpJJ9HgkeKDv4fO/CcSmnRpva2jGhOZ6KdPNMJpRxxPbpa', 'Trina Aruta', '', 'Bagong Kalsada', 'sfaufhauihfh', 'picture_1762242696_1428.png', '2025-11-04 07:51:36', 'Bagong Kalsada, Calamba City', NULL, 'id_1762242696_1428.jpg', 'clearance_1762242696_1428.jpg', 24, '2001-03-18', 'Female', NULL, 'approved', 100, '2025-11-04', 0, NULL, NULL),
(32, 'alegreiara143@gmail.com', '', '$2y$10$7HKNYJL2C00K0czIo.O0cevEVxy8msYzZ3/SbXATy22wPKc9PqJYi', 'Iara Alegre', '', 'Mayondon', '09624383354', 'picture_1762248778_8073.jpeg', '2025-11-04 09:32:58', 'Mayondon Los Baños Laguna', NULL, 'id_1762248778_8073.jpg', 'clearance_1762248778_8073.jpg', 19, '2006-03-20', 'Female', NULL, 'approved', 100, '2025-11-04', 0, NULL, NULL),
(33, 'jonjonvillanueva027@gmail.com', '', '$2y$10$4EWMNj14ojatyliwqATgl.tnGqkfhBbVDkkYRzNRDGilYDI9nR58W', 'Rodelio V. Raquel Jr. ', '', 'Lalakay', '09095220312', 'picture_1762310499_9339.jpg', '2025-11-05 02:41:39', 'Upper Dampalit Lalakay Los Baños Laguna', NULL, 'id_1762310499_9339.jpg', 'clearance_1762310499_9339.jpg', 21, '2004-10-07', 'Male', NULL, 'approved', 100, '2025-11-05', 0, NULL, NULL),
(34, 'andreajadeborja29@gmail.com', '', '$2y$10$syejL2xSueugxvtcLzLDleukCWlJzkGmVQ9HaDCvoGyAq7sowsFH6', 'Andrea Jade Borja ', '', 'Bambang ', '093180683636', 'picture_1762323276_3104.jpg', '2025-11-05 06:14:36', 'Purok 5 Extension blipai ', NULL, 'id_1762323276_3104.jpg', 'clearance_1762323276_3104.jpg', 21, '2004-03-29', 'Female', NULL, 'approved', 100, '2025-11-05', 0, NULL, NULL),
(35, 'magpantaykatherine75@gmail.com', '', '$2y$10$ITf0mhLR49AzKWCnje53sukFMID6CoRyKtJTvdnn9fdlUBAB3UIBK', 'Katherine Magpantay', '', 'Tuntungin Putho Los Baños Laguna ', '09649956549', 'picture_1762326571_1071.png', '2025-11-05 07:09:31', 'P3 tuntungin putho, los banos, laguna', NULL, 'id_1762326571_1071.png', 'clearance_1762326571_1071.png', 19, '2006-08-10', 'Female', NULL, 'approved', 100, '2025-11-05', 0, NULL, NULL),
(36, 'markpascual1112@gmail.com', '', '$2y$10$5IDV/cuKztwWsyr0RvReUOG3u28UKwi6vp9oArQcGhu0W323pBZl2', 'Mark M Pascual', '', 'San Antonio ', '09452398287', 'picture_1762335539_3606.jpg', '2025-11-05 09:38:59', 'Los Baños', NULL, 'id_1762335539_3606.jpg', 'clearance_1762335539_3606.jpg', 21, '2004-03-16', 'Male', NULL, 'approved', 100, '2025-11-05', 0, NULL, NULL),
(37, 'jhonriogonzales228@gmail.com', '', '$2y$10$yiJ5SB5c1G28iXqzlWXdUOiaE1vwkY6XgR77GMnJuvevqavS6ujUy', 'Jhon Rio Gonzales', '', 'Lalakay, Los Banos ', '09213602890', 'picture_1762407585_5892.png', '2025-11-06 05:39:45', 'Springdale Subd. Lalakay, Los Banos, Laguna', NULL, 'id_1762407585_5892.png', 'clearance_1762407585_5892.png', 22, '2003-09-14', 'Male', NULL, 'approved', 100, '2025-11-06', 0, NULL, NULL),
(38, 'cristinachu0025@gmail.com', '', '$2y$10$Mk..6.lAx1uJ/qMXie3ff.ocknxFY.Rw3hdxAJ2238m3aql/962ri', 'Cristina Mangabat', '', 'Mayondon', '0994-665-4136', 'picture_1762492926_8147.jpg', '2025-11-07 05:22:06', 'Mayondon, Los Banos, Laguna', NULL, 'id_1762492926_8147.jpg', 'clearance_1762492926_8147.jpg', 22, '2003-06-25', 'Female', NULL, 'approved', 100, '2025-11-07', 0, NULL, NULL),
(39, 'kennethgenoso18@gmail.com', '', '$2y$10$0PKIJ10.HPkPqbVra76oLecxwRzqi7rkA8PdTdJfmN9iQ8FIkBuqC', 'Kenneth Rasheed A. Geñoso', '', 'Brgy. Malinta', '09542441347', 'picture_1762493106_4910.png', '2025-11-07 05:25:06', 'Brgy. Malinta, Antique Street. Los Baños', NULL, 'id_1762493106_4910.png', 'clearance_1762493106_4910.jpg', 22, '2003-07-18', 'Male', NULL, 'approved', 80, '2025-11-07', 0, NULL, NULL),
(75, 'client75', 'client75@example.com', '', 'Client Example', '', '', '', '', '2025-11-13 13:10:41', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', 100, '2025-11-13', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `client_points`
--

CREATE TABLE `client_points` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `points` int(11) NOT NULL DEFAULT 100,
  `last_reset` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `client_reports`
--

CREATE TABLE `client_reports` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `worker_username` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hires`
--

CREATE TABLE `hires` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `schedule_date` date NOT NULL,
  `schedule_time` time NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `client_username` varchar(100) NOT NULL,
  `job_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hires`
--

INSERT INTO `hires` (`id`, `worker_id`, `client_id`, `schedule_date`, `schedule_time`, `status`, `created_at`, `client_username`, `job_id`, `full_name`) VALUES
(17, 59, 8, '2025-10-31', '17:20:00', 'Completed', '2025-10-30 07:20:38', '', 7, ''),
(18, 59, 14, '2025-11-08', '10:00:00', 'Completed', '2025-11-04 04:07:09', 'iamkristine233@gmail.com', 1, ''),
(19, 59, 39, '2025-11-07', '13:28:00', 'Completed', '2025-11-07 05:28:39', '', 8, ''),
(20, 46, 8, '2025-11-29', '22:50:00', 'Pending', '2025-11-19 21:45:40', 'juliusdonguines2018@gmail.com', 1, 'Julius M Donguines');

-- --------------------------------------------------------

--
-- Table structure for table `hire_cancellation_logs`
--

CREATE TABLE `hire_cancellation_logs` (
  `id` int(11) NOT NULL,
  `hire_id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_offers`
--

CREATE TABLE `job_offers` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `job_title` varchar(255) NOT NULL,
  `job_description` text NOT NULL,
  `schedule_date` date NOT NULL,
  `schedule_time` time NOT NULL,
  `status` enum('Pending','Accepted','Cancelled','Completed','Expired') DEFAULT 'Pending',
  `accepted_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `client_username` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `job_offers`
--

INSERT INTO `job_offers` (`id`, `client_id`, `job_title`, `job_description`, `schedule_date`, `schedule_time`, `status`, `accepted_by`, `created_at`, `client_username`) VALUES
(6, 10, 'Office Staff', 'Answering phone call, filling documents, check the status of the company ', '2025-10-28', '16:06:00', 'Pending', NULL, '2025-10-28 08:06:25', ''),
(7, 8, 'Nail', 'Nail tech', '2025-10-31', '17:20:00', 'Completed', 59, '2025-10-30 07:16:46', ''),
(8, 39, 'UI/UX Designer', 'We need a competitive UI/UX designer with extra ordinary skills in using Figma, and know what are the trends in website aesthetic', '2025-11-07', '13:28:00', 'Accepted', 59, '2025-11-07 05:28:32', '');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `client_username` varchar(100) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `sender` varchar(255) NOT NULL,
  `client_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `client_id`, `message`, `created_at`) VALUES
(2, 8, 'Your points have been automatically reset to 100.', '2025-10-30 07:15:19'),
(3, 8, 'Worker \'paladaabegail32@gmail.com\' accepted your job offer.', '2025-10-30 07:20:38'),
(4, 39, 'Worker \'paladaabegail32@gmail.com\' accepted your job offer.', '2025-11-07 05:28:39');

-- --------------------------------------------------------

--
-- Table structure for table `notification_worker`
--

CREATE TABLE `notification_worker` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification_worker`
--

INSERT INTO `notification_worker` (`id`, `worker_id`, `message`, `created_at`) VALUES
(3, 59, 'You have an appointment on October 31, 2025 at 5:20 PM with .', '2025-10-30 07:20:38'),
(4, 74, 'Your request for 100 points has been submitted and is awaiting admin approval.', '2025-11-04 07:44:41'),
(5, 59, 'You have an appointment on November 7, 2025 at 1:28 PM with .', '2025-11-07 05:28:39');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `username`, `token`, `expires_at`, `created_at`) VALUES
(1, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', '17f4ee19ae9f06bfa9520615f4c68065c3176b7f784af2ca5120ee51509fba2f', '2025-10-27 12:40:27', '2025-10-27 03:40:27'),
(2, 'paladaabegail32@gmail.com', 'paladaabegail32@gmail.com', '29c488629bb64b73d5919f13de13b13386cf9fe77435a0b9716364de4a62ae54', '2025-11-04 15:21:20', '2025-11-04 06:21:20'),
(3, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', '805dc907abee67993a0f0eeba356519adc1cc0d795c48658acb88943528d481c', '2025-11-04 15:25:38', '2025-11-04 06:25:38'),
(4, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', '0fed90ec640cb7949e42fd90968ed08feb409fb32699ae5b15472ca678093d77', '2025-11-04 15:30:09', '2025-11-04 06:30:09'),
(5, 'paladaabegail32@gmail.com', 'paladaabegail32@gmail.com', 'e41bdbadb1cd64ea8e024b6b1e9a31d92d155db719061773bb6ea781eb724859', '2025-11-04 15:30:39', '2025-11-04 06:30:39'),
(6, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', 'b21ae29b3701f459ef5b6865ea11ef7c05dbd57bece75e046348d28f0001214c', '2025-11-04 15:33:29', '2025-11-04 06:33:29'),
(7, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', 'cbfc8368f6f53a44a2c3744769b96813cac52bcb28ad57a3bbc1472eae99b8df', '2025-11-04 15:38:11', '2025-11-04 06:38:11'),
(8, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', 'a2e508705d917ccb2d99859629011a43523611f554fb50c4529bb6bbb86c71d7', '2025-11-04 15:39:37', '2025-11-04 06:39:37'),
(9, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', '37f2103e3c353e79ff43a627b748a6e396addff63ef20aed64b43e75e98b926d', '2025-11-04 15:43:30', '2025-11-04 06:43:30'),
(10, 'juliusdonguines2018@gmail.com', 'juliusdonguines2018@gmail.com', '431127c9a7575830f3cbc789aa174ec9b48d114ca22e905c293233aeb2c878d2', '2025-11-04 15:45:10', '2025-11-04 06:45:10'),
(11, 'paladaabegail32@gmail.com', 'paladaabegail32@gmail.com', 'e689370bedd96c69afcddd225bec54982feb25ebd98ea8d69b5a632ffa6b2aa3', '2025-11-04 15:46:31', '2025-11-04 06:46:31');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `worker_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reference_number` varchar(50) NOT NULL,
  `payment_date` datetime NOT NULL,
  `user_gcash` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pending_workers`
--

CREATE TABLE `pending_workers` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `skills` text DEFAULT NULL,
  `service_fee` decimal(10,2) DEFAULT NULL,
  `begy` varchar(255) DEFAULT NULL,
  `contact_num` varchar(15) DEFAULT NULL,
  `residential_address` text DEFAULT NULL,
  `picture` varchar(255) DEFAULT NULL,
  `resume` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `points_history`
--

CREATE TABLE `points_history` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `previous_points` int(11) NOT NULL,
  `new_points` int(11) NOT NULL,
  `action_date` datetime NOT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `point_requests`
--

CREATE TABLE `point_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` enum('client','worker') NOT NULL,
  `package_name` varchar(50) NOT NULL,
  `points_requested` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_proof` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `request_date` datetime NOT NULL,
  `processed_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `point_requests`
--

INSERT INTO `point_requests` (`id`, `user_id`, `user_type`, `package_name`, `points_requested`, `amount_paid`, `payment_proof`, `status`, `admin_notes`, `request_date`, `processed_date`) VALUES
(2, 74, 'worker', 'Standard Package', 100, 20.00, 'payment_worker_74_1762242281.jpg', 'pending', NULL, '2025-11-04 15:44:41', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `point_transactions`
--

CREATE TABLE `point_transactions` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `package_name` varchar(50) NOT NULL,
  `points_added` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `transaction_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `rating` float NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `feedback` text DEFAULT NULL,
  `sentiment` varchar(50) DEFAULT NULL,
  `ai_recommendations` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `worker_id`, `client_id`, `rating`, `comment`, `created_at`, `feedback`, `sentiment`, `ai_recommendations`) VALUES
(1, 59, 14, 5, 'she\'s good', '2025-11-04 04:05:33', NULL, NULL, NULL),
(43, 46, 8, 1, 'very rude and unprofessional attitude', '2025-11-14 07:45:15', NULL, NULL, NULL),
(45, 46, 1, 2, 'always late and never cleans up after work', '2025-11-14 07:59:52', NULL, NULL, NULL),
(50, 46, 8, 1, 'bad at communication and super messy at working didnt even clean up', '2025-11-14 08:13:16', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `recommendations`
--

CREATE TABLE `recommendations` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(255) NOT NULL,
  `time` time DEFAULT NULL,
  `admin_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recommendations`
--

INSERT INTO `recommendations` (`id`, `title`, `description`, `location`, `time`, `admin_id`, `created_at`) VALUES
(5, 'Construction Foreman Training', 'Training for construction trades (mason, carpenter, plumber, electrician, welder, painter) to become site supervisors. Learn project management, team coordination, safety, and leadership.', 'Barangay Mayondon Court', '13:00:00', 3, '2025-11-11 03:56:45'),
(7, 'Upskilling in Advanced Web and Software Development', 'This program focuses on enhancing technical proficiency in both frontend and backend web development. It covers advanced concepts in programming, database design, and software engineering while integrating modern tools and frameworks. Participants will strengthen their foundation in core technologies such as PHP, JavaScript, HTML, CSS, and MySQL, and gain hands-on experience with full stack development, cloud deployment, and version control for building scalable, efficient, and professional web applications.\r\n\r\nDecember 25, 2025', 'SM Calamba, 3rd Floor near cinema', '11:00:00', 3, '2025-11-11 15:28:58'),
(14, 'Automotive Master Technician Training', 'Advanced training for mechanics and automotive technicians. Covers diagnostic systems, engine overhaul, transmission repair, electrical systems, hybrid/electric vehicles, and shop management. Ideal for experienced mechanics seeking ASE certification and career advancement.', 'SM Calamba Auto Center', NULL, 3, '2025-11-13 07:56:44');

-- --------------------------------------------------------

--
-- Table structure for table `registrations`
--

CREATE TABLE `registrations` (
  `id` int(11) NOT NULL,
  `opportunity_id` int(11) NOT NULL,
  `opportunity_title` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `contact_num` varchar(20) NOT NULL,
  `brgy` varchar(255) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `skills_relationships`
--

CREATE TABLE `skills_relationships` (
  `id` int(11) NOT NULL,
  `skill` varchar(255) NOT NULL,
  `recommended_skill` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `skills_relationships`
--

INSERT INTO `skills_relationships` (`id`, `skill`, `recommended_skill`) VALUES
(1, 'PHP', 'Laravel'),
(2, 'PHP', 'Symfony'),
(3, 'JavaScript', 'React'),
(4, 'JavaScript', 'Vue.js'),
(5, 'HTML', 'CSS3'),
(6, 'CSS', 'Tailwind CSS'),
(7, 'MySQL', 'Database Optimization'),
(8, 'Web Development', 'Full Stack Development');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_category` varchar(50) NOT NULL,
  `setting_name` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `training_requests`
--

CREATE TABLE `training_requests` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) DEFAULT NULL,
  `skill_requested` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `skill_to_train` varchar(255) DEFAULT NULL,
  `worker_username` varchar(255) DEFAULT NULL,
  `motivation` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_requests`
--

INSERT INTO `training_requests` (`id`, `worker_id`, `skill_requested`, `status`, `created_at`, `skill_to_train`, `worker_username`, `motivation`) VALUES
(1, NULL, NULL, 'pending', '2025-05-15 16:43:35', 'Labor', 'juliusdonguines', 'Extra income and to learn new skills'),
(2, NULL, NULL, 'pending', '2025-10-13 03:52:28', 'electricians', 'juliusdonguines2018@gmail.com', 'fhsddsf'),
(3, NULL, NULL, 'pending', '2025-11-04 06:51:26', 'Barista', 'paladaabegail32@gmail.com', 'hehe'),
(4, NULL, NULL, 'pending', '2025-11-04 07:39:54', 'Barista', 'trinaaruta15@gmail.com', 'afsfsadgsdg'),
(5, NULL, NULL, 'pending', '2025-11-06 06:03:32', 'Barista', 'paladaabegail32@gmail.com', 'hehe\r\n');

-- --------------------------------------------------------

--
-- Table structure for table `user_registrations`
--

CREATE TABLE `user_registrations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recommendation_id` int(11) NOT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_registrations`
--

INSERT INTO `user_registrations` (`id`, `user_id`, `recommendation_id`, `registered_at`) VALUES
(1, 1, 4, '2025-05-27 03:12:52'),
(2, 46, 7, '2025-11-12 04:42:05');

-- --------------------------------------------------------

--
-- Table structure for table `workers`
--

CREATE TABLE `workers` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_initial` varchar(2) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `barangay` varchar(255) NOT NULL,
  `service_fee` decimal(10,2) NOT NULL,
  `begy` varchar(100) NOT NULL,
  `contact_num` varchar(15) NOT NULL,
  `gcash_number` varchar(20) DEFAULT NULL,
  `picture` varchar(100) NOT NULL,
  `resume` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `skills` varchar(255) NOT NULL,
  `other_skills` varchar(255) DEFAULT NULL,
  `residential_address` varchar(255) NOT NULL,
  `gov_id` varchar(255) DEFAULT NULL,
  `work_history` text DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `birth_certificate` varchar(255) DEFAULT NULL,
  `nbi_clearance` varchar(255) DEFAULT NULL,
  `barangay_clearance` varchar(255) DEFAULT NULL,
  `voter_id` varchar(255) DEFAULT NULL,
  `drug_test_clearance` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `points` int(11) DEFAULT 100,
  `last_reset` date DEFAULT curdate(),
  `last_point_reset` datetime DEFAULT current_timestamp(),
  `recommendation_id` int(11) DEFAULT NULL,
  `verification_submitted` tinyint(1) DEFAULT 0,
  `verification_submitted_at` timestamp NULL DEFAULT NULL,
  `verification_status` enum('not_submitted','pending_review','approved','rejected') DEFAULT 'not_submitted',
  `is_blacklisted` tinyint(1) DEFAULT 0,
  `blacklist_reason` text DEFAULT NULL,
  `blacklist_date` datetime DEFAULT NULL,
  `completed_jobs` int(11) DEFAULT 0,
  `total_rating` decimal(3,2) DEFAULT 0.00,
  `strike_count` int(11) DEFAULT 0,
  `is_suspended` tinyint(1) DEFAULT 0,
  `suspension_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `workers`
--

INSERT INTO `workers` (`id`, `username`, `email`, `password`, `first_name`, `middle_initial`, `last_name`, `full_name`, `barangay`, `service_fee`, `begy`, `contact_num`, `gcash_number`, `picture`, `resume`, `created_at`, `skills`, `other_skills`, `residential_address`, `gov_id`, `work_history`, `verified`, `status`, `birth_certificate`, `nbi_clearance`, `barangay_clearance`, `voter_id`, `drug_test_clearance`, `age`, `gender`, `date_of_birth`, `points`, `last_reset`, `last_point_reset`, `recommendation_id`, `verification_submitted`, `verification_submitted_at`, `verification_status`, `is_blacklisted`, `blacklist_reason`, `blacklist_date`, `completed_jobs`, `total_rating`, `strike_count`, `is_suspended`, `suspension_until`) VALUES
(36, 'jervinguevarra123@gmail.com', '', '$2y$10$ZMdUr/rKNp6gNhzIavV3Ae3cSKCB9f9DLEkFdSxGhhB081/oyT9Ky', 'Jervin', 'B', 'Guevarra', '', '', 20000.00, 'Cabuyao', '09267179547', NULL, '995718e2-5ae3-437a-850e-d09fc426bbed.jpg', NULL, '2025-10-13 03:26:05', 'Mason', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, '2025-09-29-08-59-31-LSPU-PESOLB-MOA as of 09-29-25 (1).pdf', '2025-09-29-08-59-31-LSPU-PESOLB-MOA as of 09-29-25 (1).pdf', NULL, 26, 'Male', '1999-08-05', 100, '2025-10-13', '2025-10-13 11:26:05', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(46, 'juliusdonguines2018@gmail.com', '', '$2y$10$RykcB.oI2F42/LgWXh7q9.hCdZy7JjwY.IqY9cDrPGLajK7gCh58G', 'Julius', 'M', 'Donguines', 'Julius M Donguines', '', 500.00, 'Bañadero', '09166923071', NULL, '1761834595_download (2).jpg', 'Activity 1.pdf', '2025-10-26 11:52:38', 'Web Developer', '', '0', NULL, 'Experienced web developer with 3 years building web applications using PHP, JavaScript, Python, HTML, CSS and MySQL. Developed comprehensive programming projects, multiple websites, web-based systems, and full-stack development solutions. Expert in software engineering, coding fundamentals, database design, API development, and full-stack development skills. Perfect for aspiring web developers and software engineers.', 0, 'approved', NULL, NULL, '1761834655_juliusdonguines2018@gmail.com_390c72ba-fae9-4abc-83f4-bdd8779ca640.jpg', '1761834655_juliusdonguines2018@gmail.com_390c72ba-fae9-4abc-83f4-bdd8779ca640.jpg', '1761834655_juliusdonguines2018@gmail.com_390c72ba-fae9-4abc-83f4-bdd8779ca640.jpg', 22, 'Male', '2003-09-21', 100, '2025-10-26', '2025-10-26 19:52:38', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(47, 'iamkristine233@gmail.com', '', '$2y$10$zqbt6R/KSzAq5loJE1IsxuyfeZ/RLjgNuwxT84opcFoy.6fltJ6Uq', 'Michael ', 'N', 'Magpantay ', 'Michael  N Magpantay', '', 700.00, 'Tuntungin Putho, Los Baños, Laguna ', '09636822517', NULL, 'inbound272776422793435793.jpg', NULL, '2025-10-26 13:05:37', 'Carpenter ', 'Mason, electrician, welder, foreman', '0', NULL, NULL, 0, 'approved', NULL, NULL, '1761829596_iamkristine233@gmail.com_17618295560561881399543126363758.jpg', '1761829596_iamkristine233@gmail.com_17618295841212381422927117344126.jpg', NULL, 49, 'Male', '1976-05-08', 100, '2025-10-26', '2025-10-26 21:05:37', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(48, 'duminadorvillaver@gmail.com', '', '$2y$10$I4lZgJlyC9iaxWTTJRrWMOoDBiRQm.cl.I8sZNWwfI7w9jsmQW6T.', 'Duminador ', 'J', 'Villaver ', 'Duminador  J Villaver', '', 500.00, 'Tuntungin', '09649956549', NULL, '1761644941_566634931_587950887707830_4252454600005646249_n.jpg', NULL, '2025-10-28 07:10:17', 'Wood painter', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, '17616353887472723423179787323969.jpg', '17616354000097608692711597702145.jpg', NULL, 69, 'Male', '1956-04-10', 100, '2025-10-28', '2025-10-28 15:10:17', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(50, 'parduchoeduardo8@gmail.com', '', '$2y$10$9NrNBhN7I6JD0.c5G5a4BuM3u7Nw8WzgkL/725uweehAoPhCT62Be', 'Eduardo', 'L', 'Parducho', '', '', 800.00, 'Tuntungin Putho', '09930646266', NULL, '567667276_1144545761103697_452711245279344528_n.jpg', NULL, '2025-10-28 10:08:56', 'Wood painter', 'OFW Mason, Marble fabricator, Gibson installer', '0', NULL, NULL, 0, 'approved', NULL, NULL, '569875711_1185256899701860_5054343192432966966_n.jpg', '569875711_1185256899701860_5054343192432966966_n.jpg', NULL, 51, 'Male', '1974-03-22', 100, '2025-10-28', '2025-10-28 18:08:56', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(51, 'rangejud261@gmail.com', '', '$2y$10$4tFH/uJpKbmZyrwbfQBhiehPFYORAD5uVJGD3BJRUj.mo8uY.fede', 'Jose', 'A', 'Rangel', '', '', 1000.00, 'Santa Monica', '09549932720', NULL, 'picture_1761708806_8989.png', NULL, '2025-10-29 03:33:26', 'Carpenter ', 'Chainsaw operator', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761708806_3804.jpg', 'voter_id_1761708806_2346.jpg', NULL, 55, 'Male', '1970-05-09', 100, '2025-10-29', '2025-10-29 11:33:26', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(52, 'RolandoA1966@gmail.com', '', '$2y$10$LA57gMuIoZy41oiwkgSpgOEOXpVXKc6SX/kCzQNE3d.TWzBp3vLFK', 'Rolando', 'B', 'Alcantara', '', '', 500.00, 'Tuntungin putho', '09359444450', NULL, 'picture_1761709289_7365.png', 'resume_1761709289_5988.docx', '2025-10-29 03:41:29', 'Wood painter', 'Machine operator OFW ', '2162', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761709289_1258.jpg', 'voter_id_1761709289_6517.jpg', NULL, 59, 'Male', '1966-03-08', 100, '2025-10-29', '2025-10-29 11:41:29', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(53, 'magpantaykatherine75@gmail.com', '', '$2y$10$O1tmf64AG5dfhCH2n.owa.omKOoKNuLSuboqku5Mctjy5t7HceWFu', 'Lorna', 'C', 'Amparado ', '', '', 700.00, 'Tuntungin Putho ', '09636822517', NULL, 'picture_1761711433_1045.png', NULL, '2025-10-29 04:17:13', 'Store helper', 'On-call cleaner', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761711433_1536.jpg', 'voter_id_1761711433_7573.jpg', NULL, 41, 'Female', '1983-12-07', 100, '2025-10-29', '2025-10-29 12:17:13', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(54, 'manansalajoseph69@gmail.com', '', '$2y$10$oNPft0tWV84EhretCIeWIuO8kwDL5ToagEsP5Fuo5tjRHBM.oSDDG', 'Joseph', 'G', 'Manansala', '', '', 700.00, 'Maahas', '09184958054', NULL, 'picture_1761718020_1420.png', NULL, '2025-10-29 06:07:00', 'Barber', 'Billiards table', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761718020_4733.jpg', 'voter_id_1761718020_6187.jpg', NULL, 53, 'Male', '1972-01-04', 100, '2025-10-29', '2025-10-29 14:07:00', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(55, 'aljohnyhabs@gmail.com', '', '$2y$10$VZ4lGkAoBsfFl.A5Tk6yc.NHN3lZyWwL.dG864J.NolHixtDedtOa', 'Aljohn', 'L', 'Hablanida', '', '', 350.00, 'Maahas', '09052773862', NULL, 'uploads/17617215879583312569575388321457.jpg', 'resume_1761721508_7111.docx', '2025-10-29 07:05:08', 'Mechanic', 'N/A', '5058', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761721508_9997.jpg', 'voter_id_1761721508_5683.jpg', NULL, 31, 'Male', '1994-02-17', 100, '2025-10-29', '2025-10-29 15:05:08', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(56, 'remirevo1982@gmail.com', '', '$2y$10$OCyruC3h/eEzTK67h0QTUuOdQp4sH81JoX4lYtQpp2K7Bz2bA.z0O', 'Remil', 'D', 'Tan', '', '', 1000.00, 'Malinta', '09367703720', NULL, 'picture_1761725860_3720.jpg', 'resume_1761725860_8047.docx', '2025-10-29 08:17:40', 'Mechanic', 'Driver, Pintor', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761725860_1656.jpg', 'voter_id_1761725860_4185.jpg', NULL, 43, 'Male', '1982-05-28', 100, '2025-10-29', '2025-10-29 16:17:40', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(58, 'gabbanzon5@gmail.com', '', '$2y$10$LprNxE6.kA.Wej2Yp2hU8epyEe8Te86rUyJaRWOVIdl1p3nqpmfTq', 'Gabrielle', 'C', 'Banzon', '', '', 18000.00, 'Maahas', '09955751276', NULL, 'picture_1761738253_4557.jpg', NULL, '2025-10-29 11:44:13', 'Digital Marketing Designer', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761738253_8496.jpg', 'voter_id_1761738253_1522.jpg', NULL, 22, 'Female', '2003-03-02', 100, '2025-10-29', '2025-10-29 19:44:13', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(59, 'paladaabegail32@gmail.com', '', '$2y$10$J/rIokJ9cvNQVTQVNFGhg.w7p4IvuQ7DDSduJuxRC0D50JTdOayOS', 'Abegail', '', 'Palada', '', '', 450.00, 'Timugan', '09851564914', NULL, 'picture_1761803002_6591.jpg', NULL, '2025-10-30 05:43:22', 'Nail Tech', 'Hair Rebonding', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761803002_9656.jpg', 'voter_id_1761803002_7508.jpg', NULL, 23, 'Female', '2002-05-03', 60, '2025-10-30', '2025-10-30 13:43:22', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 1, 2.00, 0, 0, NULL),
(60, 'evelynmojica@gmail.com', '', '$2y$10$aKQPuZOYil2rnZCEXao/R.VShe7mTjSDCi4tbLuEi7L1AX94MTpwO', 'Evelyn', 'L', 'Mojica', '', '', 300.00, 'Tuntungin putho', '09956751354', NULL, 'picture_1761816705_6200.png', NULL, '2025-10-30 09:31:45', 'Cashier', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761816705_9923.jpg', 'voter_id_1761816705_5279.jpg', NULL, 57, 'Female', '1968-01-20', 100, '2025-10-30', '2025-10-30 17:31:45', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(61, 'aidacoras@gmail.com', '', '$2y$10$k0hZMBHUPRzalwKteYum5eKs88YNmTU4F.pgraDuh.EY667bTi/JO', 'Aida', 'C', 'Coras', '', '', 500.00, 'Tuntungin putho', '09079808103', NULL, 'picture_1761817028_6451.png', NULL, '2025-10-30 09:37:08', 'House keeping', 'Nanny', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761817028_2351.jpg', 'voter_id_1761817028_8227.jpg', NULL, 37, 'Female', '1988-05-24', 100, '2025-10-30', '2025-10-30 17:37:08', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(62, 'jocelynvictoria@gmaiil.com', '', '$2y$10$26qKssWopYo6E9QWQ6Wd2OYg94zqmgBy0gwKl4DZb3cjlFYrLqnWe', 'Jocelyn', 'S', 'Victoria ', '', '', 200.00, 'Tuntungin putho', '091026501888', NULL, 'picture_1761817955_9834.jpg', NULL, '2025-10-30 09:52:35', 'Cashier', 'Seller', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761817955_3038.jpg', 'voter_id_1761817955_8669.jpg', NULL, 62, 'Female', '1963-03-13', 100, '2025-10-30', '2025-10-30 17:52:35', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(63, 'vjcervantes@gmail.com', '', '$2y$10$w6atPTr6I/7hgRhxALHn2eUSQocOfepXroUiDgjh8eCmhSBSkE2Vu', 'Jenkins', 'H', 'Cervantes', '', '', 600.00, 'Mayondon', '09514006910', NULL, 'picture_1761820779_2002.jpeg', NULL, '2025-10-30 10:39:39', 'Barista', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761820779_9170.jpeg', 'voter_id_1761820779_8568.jpeg', NULL, 23, 'Male', '2002-02-28', 100, '2025-10-30', '2025-10-30 18:39:39', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(64, 'arleneamparado06@gmail.com', '', '$2y$10$ckxSRu7lQ.xJNGma5.wplOviRXx71.Vo5jj94arj1GfC5a4NxIZji', 'Arlene', 'C', 'Amparado', '', '', 570.00, 'Tuntungin Putho', '09854779620', NULL, 'picture_1761873434_7089.jpg', NULL, '2025-10-31 01:17:14', 'House keeping', 'garments, production operator', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761873434_9042.jpg', 'voter_id_1761873434_3200.jpg', NULL, 32, 'Female', '1993-04-21', 100, '2025-10-31', '2025-10-31 09:17:14', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(65, 'melvingueco@gmail.com', '', '$2y$10$jvp2CQzLIkBvY8VUKbp/deC47bP2RgrvSP56ijJzUEw7MSH.qnvNa', 'Mhelvin', 'G', 'Enriquez', '', '', 690.00, 'Tuntungin Putho', '09854779626', NULL, 'picture_1761873509_6072.jpg', NULL, '2025-10-31 01:18:29', 'Production Operater', 'Garments', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761873509_3851.jpg', 'voter_id_1761873509_9844.jpg', NULL, 29, 'Female', '1996-04-19', 100, '2025-10-31', '2025-10-31 09:18:29', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(66, 'myrnapalada@gmail.com', '', '$2y$10$nGI0yeDEWA9JeutKpLIeqe3Cx5KH6Ry4GPJ9MyljOwaucVeJabEUS', 'Myrna', 'Q.', 'Palada', '', '', 1000.00, 'Mayondon', '09851564914', NULL, 'picture_1761885347_1355.jpeg', NULL, '2025-10-31 04:35:47', 'Hair dresser', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761885347_3180.png', 'voter_id_1761885347_7880.png', NULL, 36, 'Female', '1989-10-19', 100, '2025-10-31', '2025-10-31 12:35:47', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(67, 'jbsantos1083@gmail.com', '', '$2y$10$zLrcbtpxUZcahtOU/pcTROULkX61VTA.HEPChCHWD0TUQ03Si60zi', 'Benedict', '', 'Santos', '', '', 600.00, 'Mayondon ', '09535665761', NULL, 'picture_1761885688_8148.jpeg', NULL, '2025-10-31 04:41:28', 'Mechanic', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761885688_8847.jpeg', 'voter_id_1761885688_5055.jpeg', NULL, 20, 'Male', '2005-06-23', 100, '2025-10-31', '2025-10-31 12:41:28', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(68, 'badrinaliezel14@gmail.com', '', '$2y$10$v2ZmMJWdt94/joExAz3P..YVzxH8YrzfIZnEN14KoB5s1e6ky72aK', 'Liezel', 'F.', 'Badrina', '', '', 300.00, 'Tuntungin Putho', '09677935418', NULL, 'picture_1761900844_4648.jpg', NULL, '2025-10-31 08:54:04', 'Assistant ', 'N/A', '2228', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761900844_7307.jpg', 'voter_id_1761900844_8603.jpg', NULL, 21, 'Female', '2003-12-14', 100, '2025-10-31', '2025-10-31 16:54:04', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(70, 'cherrymaehernandez1219@gmail.com', '', '$2y$10$pRiZ4wrrwiEuGtqY7DGX3.brHx1A8PzOnGQ410KauzK.hx.ouOjsK', 'Cherry Mae ', 'L.', 'Hernandez', '', '', 14000.00, 'Bambang', '09535668761', NULL, 'picture_1761909615_6559.jpg', 'resume_1761909615_6126.pdf', '2025-10-31 11:20:15', 'Basic Computer Skills', 'N/A', '864', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1761909615_4892.pdf', 'voter_id_1761909615_7301.pdf', NULL, 25, 'Female', '2000-05-12', 100, '2025-10-31', '2025-10-31 19:20:15', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(71, 'siervojenelyn6@gmail.com', '', '$2y$10$2qcdhWqfLPkfdiI/Jr5XBu/0QdjAcGESecgQhh4h74ABI58tBRcKi', 'Jenelyn', '', 'Siervo', '', '', 500.00, 'Maahas', '09091160954', NULL, 'picture_1762155967_5916.jpg', NULL, '2025-11-03 07:46:07', 'Basic Computer Skills', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1762155967_5229.jpg', 'voter_id_1762155967_6366.jpg', NULL, 21, 'Female', '2004-08-28', 100, '2025-11-03', '2025-11-03 15:46:07', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(72, 'tuisamrgayson@gmail.com', '', '$2y$10$bp5NlP2/QwWBK0eFk.cMDea32LlAfZ3yBEGzsx1QRg3Rl4z6gMHSO', 'Maria', 'A', 'Tuisa', '', '', 1000.00, 'Sucol', '09512284618', NULL, 'picture_1762172061_6008.jpg', NULL, '2025-11-03 12:14:21', 'Data Management ', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1762172061_3016.jpg', 'voter_id_1762172061_2362.jpg', NULL, 25, 'Female', '2000-05-28', 100, '2025-11-03', '2025-11-03 20:14:21', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(73, 'casilijynn@gmail.com', '', '$2y$10$hVQLWOMjGYllCjM6nfYGsOZSf8BB4YmPivCg.U.7/V9T5MVK/mimC', 'Jynn Diane', 'M', 'Casili', '', '', 10000.00, 'Baybayin', '09948773310', NULL, 'picture_1762228902_6756.jpg', NULL, '2025-11-04 04:01:42', 'Web Developer', 'N/A', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1762228902_7766.jpg', 'voter_id_1762228902_4947.jpg', NULL, 22, 'Female', '2003-01-25', 100, '2025-11-04', '2025-11-04 12:01:42', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(75, 'juliusdonguines@gmail.com', '', '$2y$10$QXybo7HRRkEMx30fk09uHuyrVcOUjQXC0rXUlFwpLoykMcFMQ8cK2', 'julius', 'M', 'Donguines', 'julius M Donguines', '', 250.00, 'Bañadero', '21321312312', NULL, 'picture_1762919771_9610.jpg', 'resume_1762919771_7209.pdf', '2025-11-12 03:56:11', 'Carpenter', '', 'Calamba Laguna', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1762919771_6258.jpg', 'voter_id_1762919771_3199.jpg', NULL, 24, 'Male', '2001-06-14', 100, '2025-11-12', '2025-11-12 11:56:11', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL),
(79, '123@gmail.com', '', '$2y$10$8YTwfq6OAHrAYn0c9IIeHeR2Jvvtk/0CmJH4R0YxrlmspMewM9fGS', 'sadsadasdsa', 'as', 'asdsadsa', 'sadsadasdsa as asdsadsa', '', 21.00, 'dasdas', '2312312321312', NULL, 'picture_1763017942_1484.jpg', 'resume_1763017942_7622.pdf', '2025-11-13 07:12:22', 'Pintor', 'none', '0', NULL, NULL, 0, 'approved', NULL, NULL, 'barangay_clearance_1763017942_7537.pdf', 'voter_id_1763017942_2116.jpg', NULL, 30, 'Male', '1995-10-21', 100, '2025-11-13', '2025-11-13 15:12:22', NULL, 0, NULL, 'not_submitted', 0, NULL, NULL, 0, 0.00, 0, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `worker_history`
--

CREATE TABLE `worker_history` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `job_title` varchar(255) NOT NULL,
  `skills_used` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `worker_pending`
--

CREATE TABLE `worker_pending` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `skills` text NOT NULL,
  `service_fee` decimal(10,2) NOT NULL,
  `begy` varchar(255) NOT NULL,
  `contact_num` varchar(255) NOT NULL,
  `residential_address` text NOT NULL,
  `picture` varchar(255) NOT NULL,
  `resume` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `worker_reports`
--

CREATE TABLE `worker_reports` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `client_username` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `worker_reviews`
--

CREATE TABLE `worker_reviews` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `hire_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `worker_reviews`
--

INSERT INTO `worker_reviews` (`id`, `worker_id`, `client_id`, `hire_id`, `rating`, `review_text`, `created_at`) VALUES
(1, 59, 8, 0, 2, 'lack of experience', '2025-11-17 16:11:16');

-- --------------------------------------------------------

--
-- Table structure for table `worker_strikes`
--

CREATE TABLE `worker_strikes` (
  `id` int(11) NOT NULL,
  `worker_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `strike_number` int(11) NOT NULL,
  `hire_id` int(11) DEFAULT NULL,
  `issued_by_client` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `admin_actions`
--
ALTER TABLE `admin_actions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin_username` (`admin_username`),
  ADD KEY `idx_client_id` (`client_id`),
  ADD KEY `idx_action_type` (`action_type`),
  ADD KEY `idx_action_date` (`action_date`);

--
-- Indexes for table `admin_earnings`
--
ALTER TABLE `admin_earnings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payment_id` (`payment_id`),
  ADD KEY `worker_id` (`worker_id`);

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_username`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `ai_recommendations`
--
ALTER TABLE `ai_recommendations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_review` (`review_id`),
  ADD KEY `idx_worker` (`worker_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `client_points`
--
ALTER TABLE `client_points`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `client_reports`
--
ALTER TABLE `client_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hires`
--
ALTER TABLE `hires`
  ADD PRIMARY KEY (`id`),
  ADD KEY `worker_id` (`worker_id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `hire_cancellation_logs`
--
ALTER TABLE `hire_cancellation_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `job_offers`
--
ALTER TABLE `job_offers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `notification_worker`
--
ALTER TABLE `notification_worker`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `token` (`token`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `worker_id` (`worker_id`);

--
-- Indexes for table `pending_workers`
--
ALTER TABLE `pending_workers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `points_history`
--
ALTER TABLE `points_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `point_requests`
--
ALTER TABLE `point_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `point_transactions`
--
ALTER TABLE `point_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `worker_id` (`worker_id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `recommendations`
--
ALTER TABLE `recommendations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `registrations`
--
ALTER TABLE `registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_opportunity_id` (`opportunity_id`),
  ADD KEY `idx_session_id` (`session_id`);

--
-- Indexes for table `skills_relationships`
--
ALTER TABLE `skills_relationships`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_setting` (`setting_category`,`setting_name`);

--
-- Indexes for table `training_requests`
--
ALTER TABLE `training_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `worker_id` (`worker_id`);

--
-- Indexes for table `user_registrations`
--
ALTER TABLE `user_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_registration` (`user_id`,`recommendation_id`);

--
-- Indexes for table `workers`
--
ALTER TABLE `workers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `worker_history`
--
ALTER TABLE `worker_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_worker_id` (`worker_id`);

--
-- Indexes for table `worker_pending`
--
ALTER TABLE `worker_pending`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `worker_reports`
--
ALTER TABLE `worker_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `worker_reviews`
--
ALTER TABLE `worker_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `worker_id` (`worker_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `hire_id` (`hire_id`);

--
-- Indexes for table `worker_strikes`
--
ALTER TABLE `worker_strikes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `worker_id` (`worker_id`),
  ADD KEY `issued_by_client` (`issued_by_client`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `admin_actions`
--
ALTER TABLE `admin_actions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_earnings`
--
ALTER TABLE `admin_earnings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_recommendations`
--
ALTER TABLE `ai_recommendations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT for table `client_points`
--
ALTER TABLE `client_points`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `client_reports`
--
ALTER TABLE `client_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hires`
--
ALTER TABLE `hires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `hire_cancellation_logs`
--
ALTER TABLE `hire_cancellation_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `job_offers`
--
ALTER TABLE `job_offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notification_worker`
--
ALTER TABLE `notification_worker`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pending_workers`
--
ALTER TABLE `pending_workers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `points_history`
--
ALTER TABLE `points_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `point_requests`
--
ALTER TABLE `point_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `point_transactions`
--
ALTER TABLE `point_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `recommendations`
--
ALTER TABLE `recommendations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `registrations`
--
ALTER TABLE `registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `skills_relationships`
--
ALTER TABLE `skills_relationships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `training_requests`
--
ALTER TABLE `training_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_registrations`
--
ALTER TABLE `user_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `workers`
--
ALTER TABLE `workers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `worker_history`
--
ALTER TABLE `worker_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `worker_pending`
--
ALTER TABLE `worker_pending`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `worker_reports`
--
ALTER TABLE `worker_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `worker_reviews`
--
ALTER TABLE `worker_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `worker_strikes`
--
ALTER TABLE `worker_strikes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_earnings`
--
ALTER TABLE `admin_earnings`
  ADD CONSTRAINT `admin_earnings_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  ADD CONSTRAINT `admin_earnings_ibfk_2` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`);

--
-- Constraints for table `ai_recommendations`
--
ALTER TABLE `ai_recommendations`
  ADD CONSTRAINT `ai_recommendations_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `ratings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `client_points`
--
ALTER TABLE `client_points`
  ADD CONSTRAINT `client_points_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hires`
--
ALTER TABLE `hires`
  ADD CONSTRAINT `hires_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`),
  ADD CONSTRAINT `hires_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`);

--
-- Constraints for table `points_history`
--
ALTER TABLE `points_history`
  ADD CONSTRAINT `points_history_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `points_history_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`);

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`),
  ADD CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`);

--
-- Constraints for table `recommendations`
--
ALTER TABLE `recommendations`
  ADD CONSTRAINT `recommendations_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `training_requests`
--
ALTER TABLE `training_requests`
  ADD CONSTRAINT `training_requests_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
