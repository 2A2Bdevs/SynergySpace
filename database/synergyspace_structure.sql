-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 02, 2027 at 09:25 AM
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
-- Database: `synergyspace`
--

-- --------------------------------------------------------

--
-- Table structure for table `amenities`
--

CREATE TABLE `amenities` (
  `amenity_id` int(10) UNSIGNED NOT NULL,
  `amenity_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `amenities`
--

INSERT INTO `amenities` (`amenity_id`, `amenity_name`, `description`) VALUES
(1, 'Wi-Fi', 'Wireless internet access'),
(2, 'Meeting room', 'Shared meeting room'),
(3, 'Printer', 'Printer access'),
(4, 'Parking', 'Parking availability'),
(5, 'Kitchen', 'Kitchen or refreshment area'),
(6, 'Air conditioning', 'Air conditioning available');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(10) UNSIGNED NOT NULL,
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `party_size` int(10) UNSIGNED NOT NULL DEFAULT 1 CHECK (`party_size` > 0),
  `booking_rate_type` enum('hourly','daily') DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `booking_status` enum('pending','approved','rejected','cancelled','active','completed','expired') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','pending','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_choice` enum('venue','online_demo') NOT NULL DEFAULT 'venue',
  `payment_due_epoch` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `workspace_id`, `tenant_id`, `booking_date`, `start_time`, `end_time`, `party_size`, `booking_rate_type`, `total_amount`, `booking_status`, `payment_status`, `notes`, `created_at`, `updated_at`, `payment_choice`, `payment_due_epoch`) VALUES
(1, 6, 1, '2027-01-04', '09:00:00', '12:30:00', 1, 'hourly', 5.25, 'approved', 'unpaid', NULL, '2027-01-02 05:44:22', '2027-01-02 05:46:01', 'venue', NULL),
(2, 6, 6, '2027-01-04', '09:00:00', '11:00:00', 1, 'hourly', 3.00, 'approved', 'unpaid', NULL, '2027-01-02 06:17:10', '2027-01-02 06:20:50', 'venue', NULL),
(3, 1, 6, '2027-01-02', '16:00:00', '17:00:00', 1, 'hourly', 0.40, 'rejected', 'unpaid', NULL, '2027-01-02 06:51:32', '2027-01-02 06:52:34', 'venue', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `connections`
--

CREATE TABLE `connections` (
  `connection_id` int(10) UNSIGNED NOT NULL,
  `user_one_id` int(10) UNSIGNED NOT NULL,
  `user_two_id` int(10) UNSIGNED NOT NULL,
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `booking_one_id` int(10) UNSIGNED DEFAULT NULL,
  `booking_two_id` int(10) UNSIGNED DEFAULT NULL,
  `connection_type` enum('shared_workspace','project_collaboration','manual') NOT NULL DEFAULT 'shared_workspace',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `conversation_type` enum('direct','group') NOT NULL DEFAULT 'direct',
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `conversation_members`
--

CREATE TABLE `conversation_members` (
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `interests`
--

CREATE TABLE `interests` (
  `interest_id` int(10) UNSIGNED NOT NULL,
  `interest_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `interests`
--

INSERT INTO `interests` (`interest_id`, `interest_name`, `description`, `created_at`) VALUES
(1, 'Web Development', 'Building websites and web applications', '2026-12-27 19:51:04'),
(2, 'Mobile Applications', 'Developing mobile software', '2026-12-27 19:51:04'),
(3, 'Startups', 'Entrepreneurship and new businesses', '2026-12-27 19:51:04'),
(4, 'Artificial Intelligence', 'AI and machine learning', '2026-12-27 19:51:04'),
(5, 'Education', 'Educational projects and technology', '2026-12-27 19:51:04'),
(6, 'E-commerce', 'Online shops and digital commerce', '2026-12-27 19:51:04'),
(7, 'Graphic Design', 'Creative and visual design', '2026-12-27 19:51:04'),
(8, 'Business Networking', 'Professional relationships and collaboration', '2026-12-27 19:51:04');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `message_text` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `edited_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `moderation_cases`
--

CREATE TABLE `moderation_cases` (
  `case_id` int(10) UNSIGNED NOT NULL,
  `reporter_id` int(10) UNSIGNED NOT NULL,
  `target_id` int(10) UNSIGNED NOT NULL,
  `workspace_id` int(10) UNSIGNED DEFAULT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `category` enum('fake_listing','fraud','harassment','spam','no_show','other') NOT NULL,
  `evidence` varchar(2000) NOT NULL,
  `state` enum('open','confirmed','dismissed') NOT NULL DEFAULT 'open',
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `decision_note` varchar(2000) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `moderation_restrictions`
--

CREATE TABLE `moderation_restrictions` (
  `restriction_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `actor_id` int(10) UNSIGNED DEFAULT NULL,
  `case_id` int(10) UNSIGNED DEFAULT NULL,
  `kind` enum('suspended','deactivated') NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `started_epoch` bigint(20) UNSIGNED NOT NULL,
  `ends_epoch` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_epoch` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_by` int(10) UNSIGNED DEFAULT NULL,
  `closure_note` varchar(1000) DEFAULT NULL,
  `appeal_text` varchar(2000) DEFAULT NULL,
  `appeal_epoch` bigint(20) UNSIGNED DEFAULT NULL,
  `appeal_state` enum('pending','accepted','denied','closed') DEFAULT NULL,
  `appeal_note` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `notification_type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `related_id` int(10) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `payment_method` enum('online','cash') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_reference` varchar(255) DEFAULT NULL,
  `confirmed_by` int(10) UNSIGNED DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `project_id` int(10) UNSIGNED NOT NULL,
  `owner_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `status` enum('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_applications`
--

CREATE TABLE `project_applications` (
  `application_id` int(10) UNSIGNED NOT NULL,
  `project_id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `message` text DEFAULT NULL,
  `status` enum('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_members`
--

CREATE TABLE `project_members` (
  `project_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `member_role` varchar(100) DEFAULT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `member_status` enum('active','removed','left') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_required_skills`
--

CREATE TABLE `project_required_skills` (
  `project_id` int(10) UNSIGNED NOT NULL,
  `skill_id` int(10) UNSIGNED NOT NULL,
  `required_level` enum('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'beginner'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `recommendations`
--

CREATE TABLE `recommendations` (
  `recommendation_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `recommended_type` enum('workspace','user','project') NOT NULL,
  `recommended_id` int(10) UNSIGNED NOT NULL,
  `score` decimal(6,5) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `algorithm` varchar(50) NOT NULL DEFAULT 'content_based',
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int(10) UNSIGNED NOT NULL,
  `reviewer_id` int(10) UNSIGNED NOT NULL,
  `reviewed_user_id` int(10) UNSIGNED DEFAULT NULL,
  `workspace_id` int(10) UNSIGNED DEFAULT NULL,
  `booking_id` int(10) UNSIGNED DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `review_type` enum('workspace','tenant','professional') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` smallint(5) UNSIGNED NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'user', 'Standard authenticated user'),
(2, 'admin', 'Platform administrator');

-- --------------------------------------------------------

--
-- Table structure for table `skills`
--

CREATE TABLE `skills` (
  `skill_id` int(10) UNSIGNED NOT NULL,
  `skill_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `skills`
--

INSERT INTO `skills` (`skill_id`, `skill_name`, `description`, `created_at`) VALUES
(1, 'PHP', 'Backend web development using PHP', '2026-12-27 19:51:04'),
(2, 'MySQL', 'Relational database design and SQL', '2026-12-27 19:51:04'),
(3, 'JavaScript', 'Frontend and interactive web development', '2026-12-27 19:51:04'),
(4, 'HTML and CSS', 'Web page structure and styling', '2026-12-27 19:51:04'),
(5, 'UI/UX Design', 'User interface and user experience design', '2026-12-27 19:51:04'),
(6, 'Graphic Design', 'Visual and graphic content creation', '2026-12-27 19:51:04'),
(7, 'Digital Marketing', 'Online advertising and marketing', '2026-12-27 19:51:04'),
(8, 'Project Management', 'Planning and managing projects', '2026-12-27 19:51:04');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `account_status` enum('active','suspended','deleted') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `email_verified_at` datetime DEFAULT NULL,
  `email_verification_method` enum('local','smtp') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `account_status`, `created_at`, `updated_at`, `email_verified_at`, `email_verification_method`) VALUES
(1, 'abdulmajeedyahya@gmail.com', '$2y$10$NC/g7txvALv5djdrqd4rEOLC6dNEkHV2N8dI8bLVfEuXpsXTcNW6y', 'active', '2026-12-27 18:37:47', '2027-01-01 18:32:32', '2027-01-01 18:32:32', 'local'),
(2, 'arslanrejapov@gmail.com', '$2y$10$rJIVaZM.FMW5vI/xCK69/.BT/SxctLnfKUJzIs6KWwDaT/GDyKrj.', 'active', '2026-12-27 18:40:27', '2026-12-27 18:40:27', NULL, NULL),
(3, 'zhang@gmail.com', '$2y$10$iSJcBHCLTBKTBMScUYysg.U1dnsvwFp0ez3NId34n6xkecTZUUNS.', 'active', '2026-12-29 03:05:56', '2027-01-01 19:13:54', NULL, NULL),
(5, 'abdulmajeedyahya026@gmail.com', '$2y$10$IIVokmTRHc8TzItnd0/Mr.xH3EutaJe1xmXAus7bsjcuPxtnSuq7q', 'active', '2027-01-01 18:44:38', '2027-01-01 18:45:07', '2027-01-01 18:45:07', 'local'),
(6, 'ebrahimali@gmail.com', '$2y$10$AkkF.ow.4f1cfl1Z5kt5eepAkaf8OcFp22.AbFzh5WVq2SvleMmi6', 'active', '2027-01-02 06:16:01', '2027-01-02 06:58:00', '2027-01-02 06:16:25', 'local'),
(7, 'baygeldi@gmail.com', '$2y$10$dGElCtpAZb.pzzptNqnwj.ZGgLqESstJFMEJdXJSiKCHzhBGb5UCO', 'active', '2027-01-02 07:55:33', '2027-01-02 07:55:47', '2027-01-02 07:55:47', 'local');

-- --------------------------------------------------------

--
-- Table structure for table `user_email_verifications`
--

CREATE TABLE `user_email_verifications` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `code_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `expires_at` datetime NOT NULL,
  `failed_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `sent_at` datetime NOT NULL,
  `send_window_started_at` datetime NOT NULL,
  `send_count` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_interactions`
--

CREATE TABLE `user_interactions` (
  `interaction_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `entity_type` enum('workspace','user','project') NOT NULL,
  `entity_id` int(10) UNSIGNED NOT NULL,
  `interaction_type` enum('view','search','save','booking','rating','application','message') NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_interests`
--

CREATE TABLE `user_interests` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `interest_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_interests`
--

INSERT INTO `user_interests` (`user_id`, `interest_id`, `created_at`) VALUES
(1, 1, '2026-12-31 02:24:53'),
(1, 4, '2026-12-31 02:24:53'),
(1, 5, '2026-12-31 02:24:53'),
(1, 6, '2026-12-31 02:24:53'),
(3, 2, '2026-12-29 03:07:39'),
(3, 5, '2026-12-29 03:07:39'),
(3, 7, '2026-12-29 03:07:39');

-- --------------------------------------------------------

--
-- Table structure for table `user_profiles`
--

CREATE TABLE `user_profiles` (
  `profile_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `biography` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `visibility` enum('public','connections','private') NOT NULL DEFAULT 'public',
  `verification_status` enum('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_profiles`
--

INSERT INTO `user_profiles` (`profile_id`, `user_id`, `full_name`, `phone`, `biography`, `profile_image`, `city`, `visibility`, `verification_status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Abood', '19700736544', 'Muslim', NULL, '杭州市', 'public', 'unverified', '2026-12-27 18:37:47', '2026-12-27 19:33:16'),
(2, 2, 'Arslan', NULL, NULL, NULL, NULL, 'public', 'unverified', '2026-12-27 18:40:27', '2026-12-27 18:40:27'),
(3, 3, 'Zhang', '7788996633', 'teacher', NULL, '杭州市', 'public', 'unverified', '2026-12-29 03:05:56', '2026-12-29 03:07:39'),
(5, 5, 'Abdulmajeed Tawfik Ahmed Yahya', NULL, NULL, NULL, NULL, 'public', 'unverified', '2027-01-01 18:44:38', '2027-01-01 18:44:38'),
(6, 6, 'Ebrahim Al thanebi', NULL, NULL, NULL, NULL, 'public', 'unverified', '2027-01-02 06:16:01', '2027-01-02 06:16:01'),
(7, 7, 'MUHAMMETGYLYJOV Baygeldi', NULL, NULL, NULL, NULL, 'public', 'unverified', '2027-01-02 07:55:33', '2027-01-02 07:55:33');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `role_id` smallint(5) UNSIGNED NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_at`) VALUES
(1, 1, '2026-12-27 18:37:47'),
(2, 1, '2026-12-27 18:40:27'),
(3, 1, '2026-12-29 03:05:56'),
(5, 1, '2027-01-01 18:44:38'),
(5, 2, '2027-01-01 18:47:50'),
(6, 1, '2027-01-02 06:16:01'),
(7, 1, '2027-01-02 07:55:33');

-- --------------------------------------------------------

--
-- Table structure for table `user_skills`
--

CREATE TABLE `user_skills` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `skill_id` int(10) UNSIGNED NOT NULL,
  `skill_level` enum('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'beginner',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_skills`
--

INSERT INTO `user_skills` (`user_id`, `skill_id`, `skill_level`, `created_at`) VALUES
(1, 1, 'beginner', '2026-12-31 02:24:53'),
(1, 2, 'beginner', '2026-12-31 02:24:53'),
(1, 3, 'beginner', '2026-12-31 02:24:53'),
(1, 4, 'beginner', '2026-12-31 02:24:53'),
(3, 2, 'beginner', '2026-12-29 03:07:39'),
(3, 4, 'beginner', '2026-12-29 03:07:39'),
(3, 6, 'beginner', '2026-12-29 03:07:39');

-- --------------------------------------------------------

--
-- Table structure for table `workspaces`
--

CREATE TABLE `workspaces` (
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `owner_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `workspace_type` enum('desk','room','office') NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `hourly_rate` decimal(10,2) DEFAULT NULL,
  `daily_rate` decimal(10,2) DEFAULT NULL,
  `monthly_rate` decimal(10,2) DEFAULT NULL,
  `capacity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` enum('draft','published','inactive') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `verification_status` enum('pending','verified','held','rejected') NOT NULL DEFAULT 'pending',
  `verification_note` varchar(1000) DEFAULT NULL,
  `verification_reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspaces`
--

INSERT INTO `workspaces` (`workspace_id`, `owner_id`, `title`, `description`, `workspace_type`, `address`, `city`, `latitude`, `longitude`, `hourly_rate`, `daily_rate`, `monthly_rate`, `capacity`, `status`, `created_at`, `updated_at`, `verification_status`, `verification_note`, `verification_reviewed_at`) VALUES
(1, 1, 'Creativity workspace', 'This workspace is listed specifically for those who are hardworking displined and creative people.', 'desk', '留和路288号', '杭州市', NULL, NULL, 0.40, 0.25, 0.15, 25, 'published', '2026-12-27 21:05:09', '2027-01-02 07:51:18', 'verified', 'It is verified after reviewing', '2027-01-02 15:51:18'),
(3, 1, 'Arslan Workspace', 'beside my house workspace', 'office', '_____', 'Mary', 37.5901880, 61.8728419, 0.39, 0.27, 0.21, 1, 'published', '2026-12-27 21:26:03', '2026-12-27 21:26:03', 'pending', NULL, NULL),
(4, 3, 'Zhang Workspace', 'A workspace for teachers', 'office', 'hangzhou xihu district', '杭州市', 29.2620290, 120.4593670, 0.45, 0.27, 0.22, 12, 'inactive', '2026-12-29 03:12:50', '2027-01-01 19:13:51', 'pending', NULL, NULL),
(6, 5, 'Kings Workspace', 'A royal workspace', 'room', 'Sana\'a Hadah', 'Sana', 15.3083635, 44.1895718, 1.50, 0.90, 0.75, 15, 'published', '2027-01-01 19:49:15', '2027-01-01 19:49:15', 'pending', NULL, NULL),
(7, 7, 'Coding workspace', 'for code part', 'desk', 'yiwu city', '义乌', 30.2618228, 119.9921357, 4.50, 30.00, 500.00, 20, 'published', '2027-01-02 08:01:24', '2027-01-02 08:01:24', 'pending', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `workspace_amenities`
--

CREATE TABLE `workspace_amenities` (
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `amenity_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_amenities`
--

INSERT INTO `workspace_amenities` (`workspace_id`, `amenity_id`) VALUES
(1, 1),
(1, 2),
(1, 5),
(1, 6),
(6, 1),
(6, 2),
(6, 3),
(6, 4),
(6, 5),
(6, 6),
(7, 3),
(7, 4),
(7, 6);

-- --------------------------------------------------------

--
-- Table structure for table `workspace_availability`
--

CREATE TABLE `workspace_availability` (
  `availability_id` int(10) UNSIGNED NOT NULL,
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `available_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('available','blocked') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workspace_images`
--

CREATE TABLE `workspace_images` (
  `image_id` int(10) UNSIGNED NOT NULL,
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_images`
--

INSERT INTO `workspace_images` (`image_id`, `workspace_id`, `image_path`, `is_primary`, `sort_order`, `uploaded_at`) VALUES
(1, 1, 'uploads/workspaces/1f8bbcc382635f451ca02348e99f5fe7.jpg', 1, 0, '2026-12-31 02:31:31'),
(2, 6, 'uploads/workspaces/42f630cc8184f943f507b5e2fd9f8280.jpg', 1, 0, '2027-01-01 20:28:06');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_opening_hours`
--

CREATE TABLE `workspace_opening_hours` (
  `opening_hour_id` int(10) UNSIGNED NOT NULL,
  `workspace_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` tinyint(3) UNSIGNED NOT NULL,
  `effective_from` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ;

--
-- Dumping data for table `workspace_opening_hours`
--

INSERT INTO `workspace_opening_hours` (`opening_hour_id`, `workspace_id`, `day_of_week`, `effective_from`, `start_time`, `end_time`) VALUES
(1, 6, 1, '2027-01-01', '09:00:00', '17:00:00'),
(2, 6, 2, '2027-01-01', '09:00:00', '17:00:00'),
(3, 6, 3, '2027-01-01', '09:00:00', '17:00:00'),
(4, 6, 4, '2027-01-01', '09:00:00', '17:00:00'),
(5, 6, 5, '2027-01-01', '09:00:00', '17:00:00'),
(6, 1, 1, '2027-01-02', '09:00:00', '17:00:00'),
(7, 1, 2, '2027-01-02', '09:00:00', '17:00:00'),
(8, 1, 3, '2027-01-02', '09:00:00', '17:00:00'),
(9, 1, 4, '2027-01-02', '09:00:00', '17:00:00'),
(10, 1, 5, '2027-01-02', '09:00:00', '17:00:00'),
(11, 1, 6, '2027-01-02', '09:00:00', '17:00:00'),
(12, 1, 7, '2027-01-02', '09:00:00', '17:00:00'),
(13, 7, 1, '2027-01-02', '09:00:00', '17:00:00'),
(14, 7, 2, '2027-01-02', '09:00:00', '17:00:00'),
(15, 7, 3, '2027-01-02', '09:00:00', '17:00:00'),
(16, 7, 4, '2027-01-02', '09:00:00', '17:00:00'),
(17, 7, 5, '2027-01-02', '09:00:00', '17:00:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `amenities`
--
ALTER TABLE `amenities`
  ADD PRIMARY KEY (`amenity_id`),
  ADD UNIQUE KEY `amenity_name` (`amenity_name`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `idx_bookings_workspace_date` (`workspace_id`,`booking_date`),
  ADD KEY `idx_bookings_tenant_date` (`tenant_id`,`booking_date`);

--
-- Indexes for table `connections`
--
ALTER TABLE `connections`
  ADD PRIMARY KEY (`connection_id`),
  ADD UNIQUE KEY `uq_connection_pair_workspace` (`user_one_id`,`user_two_id`,`workspace_id`),
  ADD KEY `fk_connections_workspace` (`workspace_id`),
  ADD KEY `fk_connections_booking_one` (`booking_one_id`),
  ADD KEY `fk_connections_booking_two` (`booking_two_id`),
  ADD KEY `idx_connections_user_one` (`user_one_id`),
  ADD KEY `idx_connections_user_two` (`user_two_id`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`conversation_id`),
  ADD KEY `fk_conversations_creator` (`created_by`);

--
-- Indexes for table `conversation_members`
--
ALTER TABLE `conversation_members`
  ADD PRIMARY KEY (`conversation_id`,`user_id`),
  ADD KEY `fk_conversation_members_user` (`user_id`);

--
-- Indexes for table `interests`
--
ALTER TABLE `interests`
  ADD PRIMARY KEY (`interest_id`),
  ADD UNIQUE KEY `interest_name` (`interest_name`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `fk_messages_sender` (`sender_id`),
  ADD KEY `idx_messages_conversation_time` (`conversation_id`,`sent_at`);

--
-- Indexes for table `moderation_cases`
--
ALTER TABLE `moderation_cases`
  ADD PRIMARY KEY (`case_id`),
  ADD KEY `state` (`state`,`case_id`),
  ADD KEY `target_id` (`target_id`,`category`,`reviewed_at`),
  ADD KEY `reporter_id` (`reporter_id`),
  ADD KEY `workspace_id` (`workspace_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `moderation_restrictions`
--
ALTER TABLE `moderation_restrictions`
  ADD PRIMARY KEY (`restriction_id`),
  ADD KEY `user_id` (`user_id`,`closed_epoch`),
  ADD KEY `ends_epoch` (`ends_epoch`,`closed_epoch`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `closed_by` (`closed_by`),
  ADD KEY `case_id` (`case_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_payments_confirmer` (`confirmed_by`),
  ADD KEY `idx_payments_booking` (`booking_id`),
  ADD KEY `idx_payments_status` (`payment_status`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`project_id`),
  ADD KEY `idx_projects_status` (`status`),
  ADD KEY `idx_projects_owner` (`owner_id`);

--
-- Indexes for table `project_applications`
--
ALTER TABLE `project_applications`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `uq_project_applicant` (`project_id`,`applicant_id`),
  ADD KEY `fk_project_applications_applicant` (`applicant_id`);

--
-- Indexes for table `project_members`
--
ALTER TABLE `project_members`
  ADD PRIMARY KEY (`project_id`,`user_id`),
  ADD KEY `fk_project_members_user` (`user_id`);

--
-- Indexes for table `project_required_skills`
--
ALTER TABLE `project_required_skills`
  ADD PRIMARY KEY (`project_id`,`skill_id`),
  ADD KEY `fk_project_required_skills_skill` (`skill_id`);

--
-- Indexes for table `recommendations`
--
ALTER TABLE `recommendations`
  ADD PRIMARY KEY (`recommendation_id`),
  ADD KEY `idx_recommendations_user` (`user_id`,`recommended_type`,`score`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `fk_reviews_reviewer` (`reviewer_id`),
  ADD KEY `fk_reviews_booking` (`booking_id`),
  ADD KEY `idx_reviews_workspace` (`workspace_id`),
  ADD KEY `idx_reviews_reviewed_user` (`reviewed_user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `skills`
--
ALTER TABLE `skills`
  ADD PRIMARY KEY (`skill_id`),
  ADD UNIQUE KEY `skill_name` (`skill_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_email_verifications`
--
ALTER TABLE `user_email_verifications`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_interactions`
--
ALTER TABLE `user_interactions`
  ADD PRIMARY KEY (`interaction_id`),
  ADD KEY `idx_interactions_user_time` (`user_id`,`created_at`),
  ADD KEY `idx_interactions_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `user_interests`
--
ALTER TABLE `user_interests`
  ADD PRIMARY KEY (`user_id`,`interest_id`),
  ADD KEY `fk_user_interests_interest` (`interest_id`);

--
-- Indexes for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `fk_user_roles_role` (`role_id`);

--
-- Indexes for table `user_skills`
--
ALTER TABLE `user_skills`
  ADD PRIMARY KEY (`user_id`,`skill_id`),
  ADD KEY `fk_user_skills_skill` (`skill_id`);

--
-- Indexes for table `workspaces`
--
ALTER TABLE `workspaces`
  ADD PRIMARY KEY (`workspace_id`),
  ADD KEY `idx_workspaces_owner` (`owner_id`),
  ADD KEY `idx_workspaces_city_status` (`city`,`status`);

--
-- Indexes for table `workspace_amenities`
--
ALTER TABLE `workspace_amenities`
  ADD PRIMARY KEY (`workspace_id`,`amenity_id`),
  ADD KEY `fk_workspace_amenities_amenity` (`amenity_id`);

--
-- Indexes for table `workspace_availability`
--
ALTER TABLE `workspace_availability`
  ADD PRIMARY KEY (`availability_id`),
  ADD KEY `idx_workspace_availability_lookup` (`workspace_id`,`available_date`,`status`);

--
-- Indexes for table `workspace_images`
--
ALTER TABLE `workspace_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `idx_workspace_images_workspace` (`workspace_id`);

--
-- Indexes for table `workspace_opening_hours`
--
ALTER TABLE `workspace_opening_hours`
  ADD PRIMARY KEY (`opening_hour_id`),
  ADD UNIQUE KEY `uq_workspace_weekday` (`workspace_id`,`day_of_week`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `amenities`
--
ALTER TABLE `amenities`
  MODIFY `amenity_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `connections`
--
ALTER TABLE `connections`
  MODIFY `connection_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `conversation_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `interests`
--
ALTER TABLE `interests`
  MODIFY `interest_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `moderation_cases`
--
ALTER TABLE `moderation_cases`
  MODIFY `case_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `moderation_restrictions`
--
ALTER TABLE `moderation_restrictions`
  MODIFY `restriction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `project_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_applications`
--
ALTER TABLE `project_applications`
  MODIFY `application_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `recommendations`
--
ALTER TABLE `recommendations`
  MODIFY `recommendation_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `skills`
--
ALTER TABLE `skills`
  MODIFY `skill_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_interactions`
--
ALTER TABLE `user_interactions`
  MODIFY `interaction_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_profiles`
--
ALTER TABLE `user_profiles`
  MODIFY `profile_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `workspaces`
--
ALTER TABLE `workspaces`
  MODIFY `workspace_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `workspace_availability`
--
ALTER TABLE `workspace_availability`
  MODIFY `availability_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `workspace_images`
--
ALTER TABLE `workspace_images`
  MODIFY `image_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `workspace_opening_hours`
--
ALTER TABLE `workspace_opening_hours`
  MODIFY `opening_hour_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bookings_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON UPDATE CASCADE;

--
-- Constraints for table `connections`
--
ALTER TABLE `connections`
  ADD CONSTRAINT `fk_connections_booking_one` FOREIGN KEY (`booking_one_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_connections_booking_two` FOREIGN KEY (`booking_two_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_connections_user_one` FOREIGN KEY (`user_one_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_connections_user_two` FOREIGN KEY (`user_two_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_connections_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `fk_conversations_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `conversation_members`
--
ALTER TABLE `conversation_members`
  ADD CONSTRAINT `fk_conversation_members_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_conversation_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `moderation_cases`
--
ALTER TABLE `moderation_cases`
  ADD CONSTRAINT `moderation_cases_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `moderation_cases_ibfk_2` FOREIGN KEY (`target_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `moderation_cases_ibfk_3` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `moderation_cases_ibfk_4` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `moderation_cases_ibfk_5` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `moderation_restrictions`
--
ALTER TABLE `moderation_restrictions`
  ADD CONSTRAINT `moderation_restrictions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `moderation_restrictions_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `moderation_restrictions_ibfk_3` FOREIGN KEY (`closed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `moderation_restrictions_ibfk_4` FOREIGN KEY (`case_id`) REFERENCES `moderation_cases` (`case_id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_confirmer` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `fk_projects_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `project_applications`
--
ALTER TABLE `project_applications`
  ADD CONSTRAINT `fk_project_applications_applicant` FOREIGN KEY (`applicant_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_project_applications_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `project_members`
--
ALTER TABLE `project_members`
  ADD CONSTRAINT `fk_project_members_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_project_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `project_required_skills`
--
ALTER TABLE `project_required_skills`
  ADD CONSTRAINT `fk_project_required_skills_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`project_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_project_required_skills_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`skill_id`) ON UPDATE CASCADE;

--
-- Constraints for table `recommendations`
--
ALTER TABLE `recommendations`
  ADD CONSTRAINT `fk_recommendations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_reviewed_user` FOREIGN KEY (`reviewed_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `user_email_verifications`
--
ALTER TABLE `user_email_verifications`
  ADD CONSTRAINT `fk_email_verification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_interactions`
--
ALTER TABLE `user_interactions`
  ADD CONSTRAINT `fk_user_interactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_interests`
--
ALTER TABLE `user_interests`
  ADD CONSTRAINT `fk_user_interests_interest` FOREIGN KEY (`interest_id`) REFERENCES `interests` (`interest_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_interests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_skills`
--
ALTER TABLE `user_skills`
  ADD CONSTRAINT `fk_user_skills_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`skill_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_skills_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `workspaces`
--
ALTER TABLE `workspaces`
  ADD CONSTRAINT `fk_workspaces_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `workspace_amenities`
--
ALTER TABLE `workspace_amenities`
  ADD CONSTRAINT `fk_workspace_amenities_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`amenity_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_workspace_amenities_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `workspace_availability`
--
ALTER TABLE `workspace_availability`
  ADD CONSTRAINT `fk_workspace_availability_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `workspace_images`
--
ALTER TABLE `workspace_images`
  ADD CONSTRAINT `fk_workspace_images_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `workspace_opening_hours`
--
ALTER TABLE `workspace_opening_hours`
  ADD CONSTRAINT `fk_workspace_opening_hours_workspace` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`workspace_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
