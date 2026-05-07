-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 19, 2026 at 09:11 AM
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
-- Database: `elderly_care_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(200) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 5, 'Register', 'Registered as admin', '::1', '2026-03-12 18:50:30'),
(2, 5, 'Logout', '', '::1', '2026-03-12 18:54:43'),
(3, 6, 'Register', 'Registered as doctor', '::1', '2026-03-12 18:55:01'),
(4, 6, 'Logout', '', '::1', '2026-03-12 18:55:57'),
(5, 7, 'Register', 'Registered as caregiver', '::1', '2026-03-12 18:57:00'),
(6, 7, 'Logout', '', '::1', '2026-03-12 18:57:45'),
(7, 8, 'Register', 'Registered as family', '::1', '2026-03-12 18:58:03'),
(8, 8, 'Logout', '', '::1', '2026-03-12 18:58:10'),
(9, 6, 'Login', 'Logged in', '::1', '2026-03-12 18:58:27'),
(10, 6, 'Patient Registered', 'Elderly: lilian jerono', '::1', '2026-03-12 19:01:30'),
(11, 6, 'Added Treatment', 'Elderly 4', '::1', '2026-03-12 19:04:03'),
(12, 6, 'Prescribed Medication', 'metforming for elderly 4', '::1', '2026-03-12 19:04:36'),
(13, 6, 'Recorded Vitals', 'Elderly 4 level=warning', '::1', '2026-03-12 19:06:44'),
(14, 6, 'Logout', '', '::1', '2026-03-12 19:12:15'),
(15, 5, 'Login', 'Logged in', '::1', '2026-03-12 19:12:48'),
(16, 5, 'Logout', '', '::1', '2026-03-12 19:21:19'),
(17, 6, 'Login', 'Logged in', '::1', '2026-03-12 19:21:35'),
(18, 6, 'Logout', '', '::1', '2026-03-12 19:34:42'),
(19, 7, 'Login', 'Logged in', '::1', '2026-03-12 19:37:43'),
(20, 7, 'Unlinked Family', 'Elderly 4', '::1', '2026-03-12 19:38:36'),
(21, 7, 'Linked Family', 'Elderly 4 → Family user 8', '::1', '2026-03-12 19:38:47'),
(22, 7, 'Logout', '', '::1', '2026-03-12 19:39:14'),
(23, 8, 'Login', 'Logged in', '::1', '2026-03-12 19:39:46'),
(24, 8, 'Logout', '', '::1', '2026-03-12 19:44:09'),
(25, 5, 'Login', 'Logged in', '::1', '2026-03-12 19:46:38'),
(26, 5, 'Logout', '', '::1', '2026-03-12 21:18:53'),
(27, 6, 'Login', 'Logged in', '::1', '2026-03-13 07:05:28'),
(28, 6, 'Appointment Added', 'monthly check up on 2026-03-20T09:00', '::1', '2026-03-13 07:09:07'),
(29, 6, 'Logout', '', '::1', '2026-03-13 07:26:32'),
(30, 8, 'Login', 'Logged in', '::1', '2026-03-13 07:26:56'),
(31, 8, 'Logout', '', '::1', '2026-03-13 07:27:29'),
(32, 7, 'Login', 'Logged in', '::1', '2026-03-13 07:27:47'),
(33, 7, 'Logout', '', '::1', '2026-03-13 07:28:44'),
(34, 5, 'Login', 'Logged in', '::1', '2026-03-13 08:01:59'),
(35, 5, 'Logout', '', '::1', '2026-03-13 08:02:53'),
(36, 5, 'Login', 'Logged in', '::1', '2026-03-13 12:25:15'),
(37, 5, 'Logout', '', '::1', '2026-03-13 12:28:04'),
(38, 6, 'Login', 'Logged in', '::1', '2026-03-13 12:28:20'),
(39, 6, 'Logout', '', '::1', '2026-03-13 12:33:59'),
(40, 7, 'Login', 'Logged in', '::1', '2026-03-13 12:35:50'),
(41, 7, 'Unlinked Family', 'Elderly 4', '::1', '2026-03-13 12:36:28'),
(42, 7, 'Logout', '', '::1', '2026-03-13 12:36:34'),
(43, 8, 'Login', 'Logged in', '::1', '2026-03-13 12:36:48'),
(44, 8, 'Logout', '', '::1', '2026-03-13 12:37:01'),
(45, 7, 'Login', 'Logged in', '::1', '2026-03-13 12:37:17'),
(46, 7, 'Linked Family', 'Elderly 4 → Family user 8', '::1', '2026-03-13 12:38:56'),
(47, 7, 'Logout', '', '::1', '2026-03-13 12:39:00'),
(48, 8, 'Login', 'Logged in', '::1', '2026-03-13 12:39:14'),
(49, 8, 'Logout', '', '::1', '2026-03-13 12:42:22'),
(50, 6, 'Login', 'Logged in', '::1', '2026-03-14 11:52:20'),
(51, 6, 'Logout', '', '::1', '2026-03-14 11:57:14'),
(52, 7, 'Login', 'Logged in', '::1', '2026-03-14 11:57:29'),
(53, 7, 'Logout', '', '::1', '2026-03-14 11:58:07'),
(54, 5, 'Login', 'Logged in', '::1', '2026-03-14 13:28:47'),
(55, 5, 'Logout', '', '::1', '2026-03-14 13:31:18'),
(56, 7, 'Login', 'Logged in', '::1', '2026-03-14 13:31:35'),
(57, 7, 'Unlinked Family', 'Elderly 4', '::1', '2026-03-14 13:32:38'),
(58, 7, 'Linked Family', 'Elderly 4 → Family user 8', '::1', '2026-03-14 13:32:53'),
(59, 7, 'Medication Given', 'Med 10 Elderly 4', '::1', '2026-03-14 13:33:41'),
(60, 7, 'Logout', '', '::1', '2026-03-14 13:34:00'),
(61, 6, 'Login', 'Logged in', '::1', '2026-03-14 13:36:17'),
(62, 6, 'Logout', '', '::1', '2026-03-14 13:37:58'),
(63, 7, 'Login', 'Logged in', '::1', '2026-03-14 13:38:24'),
(64, 7, 'Logout', '', '::1', '2026-03-14 13:38:57'),
(65, 8, 'Login', 'Logged in', '::1', '2026-03-14 13:39:17'),
(66, 8, 'Logout', '', '::1', '2026-03-14 13:40:27'),
(67, 6, 'Login', 'Logged in', '::1', '2026-03-14 13:40:41'),
(68, 6, 'Logout', '', '::1', '2026-03-14 13:44:28'),
(69, 7, 'Login', 'Logged in', '::1', '2026-03-14 13:45:05'),
(70, 7, 'Logout', '', '::1', '2026-03-14 13:51:38'),
(71, 8, 'Login', 'Logged in', '::1', '2026-03-14 13:51:52'),
(72, 8, 'Logout', '', '::1', '2026-03-14 13:52:48'),
(73, 6, 'Login', 'Logged in', '::1', '2026-03-14 13:53:04'),
(74, 5, 'Login', 'Logged in', '192.168.179.171', '2026-03-14 14:08:18'),
(75, 6, 'Login', 'Logged in', '192.168.179.171', '2026-03-14 14:09:55'),
(76, 7, 'Login', 'Logged in', '192.168.179.171', '2026-03-14 14:10:32'),
(77, 6, 'Login', 'Logged in', '::1', '2026-03-15 12:56:43'),
(78, 6, 'AI Medications Saved', 'Elderly 4 — 2 meds saved from AI recommendation', '::1', '2026-03-15 14:18:00'),
(79, 6, 'AI Medications Saved', 'Elderly 4 — 2 meds saved from AI recommendation', '::1', '2026-03-15 14:33:00'),
(80, 6, 'AI Medications Saved', 'Elderly 4 — 2 meds saved from AI recommendation', '::1', '2026-03-15 14:33:13'),
(81, 6, 'AI Meal Plan Saved', 'Elderly 4', '::1', '2026-03-15 14:34:20'),
(82, 6, 'Logout', '', '::1', '2026-03-15 14:35:47'),
(83, 7, 'Login', 'Logged in', '::1', '2026-03-15 14:36:13'),
(84, 7, 'Medication Given', 'Med 15 Elderly 4', '::1', '2026-03-15 14:36:43'),
(85, 7, 'Logout', '', '::1', '2026-03-15 14:49:16'),
(86, 8, 'Login', 'Logged in', '::1', '2026-03-15 14:49:28'),
(87, 8, 'Logout', '', '::1', '2026-03-15 14:50:13'),
(88, 7, 'Login', 'Logged in', '::1', '2026-03-15 14:50:28'),
(89, 7, 'Logout', '', '::1', '2026-03-15 14:53:28'),
(90, 6, 'Login', 'Logged in', '::1', '2026-03-15 14:53:56'),
(91, 6, 'Logout', '', '::1', '2026-03-15 14:58:54'),
(92, 6, 'Login', 'Logged in', '::1', '2026-03-16 09:00:21'),
(93, 6, 'AI Meal Plan Saved', 'Elderly 4', '::1', '2026-03-16 09:04:42');

-- --------------------------------------------------------

--
-- Table structure for table `alerts`
--

CREATE TABLE `alerts` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `vital_id` int(11) DEFAULT NULL,
  `alert_type` varchar(80) NOT NULL,
  `severity` enum('low','medium','high','critical') DEFAULT 'medium',
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `is_resolved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alerts`
--

INSERT INTO `alerts` (`id`, `elderly_id`, `vital_id`, `alert_type`, `severity`, `message`, `is_read`, `is_resolved`, `created_at`) VALUES
(1, 1, 2, 'High Blood Glucose', 'medium', 'Blood glucose 145 mg/dL - above normal range (70-140)', 1, 1, '2026-03-12 17:32:57'),
(2, 2, 5, 'Hypertensive Crisis', 'critical', 'BP 155/95 mmHg - critically elevated! Immediate attention required', 0, 0, '2026-03-12 17:32:57'),
(3, 2, 5, 'High Blood Glucose', 'high', 'Blood glucose 180 mg/dL - significantly elevated', 0, 0, '2026-03-12 17:32:57'),
(4, 3, 8, 'Low Oxygen Saturation', 'high', 'Oxygen saturation 92% - below safe range. Monitor breathing closely', 0, 0, '2026-03-12 17:32:57'),
(5, 3, 9, 'Low Oxygen Saturation', 'critical', 'Oxygen saturation 91% - critically low! Immediate intervention needed', 0, 0, '2026-03-12 17:32:57'),
(6, 4, 11, 'Low Oxygen Saturation', 'high', 'Oxygen 90% - below safe range', 1, 1, '2026-03-12 19:06:44');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `scheduled_by` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `appointment_datetime` datetime NOT NULL,
  `duration_mins` int(11) DEFAULT 30,
  `type` enum('Checkup','Emergency','Follow-up','Specialist','Other') DEFAULT 'Checkup',
  `status` enum('Scheduled','Completed','Cancelled','No-show') DEFAULT 'Scheduled',
  `notes` text DEFAULT NULL,
  `outcome` text DEFAULT NULL,
  `outcome_recorded_at` timestamp NULL DEFAULT NULL,
  `reminder_sent` tinyint(1) DEFAULT 0,
  `outcome_recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `elderly_id`, `doctor_id`, `scheduled_by`, `title`, `appointment_datetime`, `duration_mins`, `type`, `status`, `notes`, `outcome`, `outcome_recorded_at`, `reminder_sent`, `outcome_recorded_by`, `created_at`) VALUES
(1, 1, 2, 3, 'Monthly BP & Diabetes Review', '2026-03-19 20:32:57', 30, 'Checkup', 'Scheduled', 'Regular monthly review of hypertension and diabetes management. Bring medication list.', NULL, NULL, 0, NULL, '2026-03-12 17:32:57'),
(2, 2, 2, 3, 'Neurology Consultation', '2026-03-26 20:32:57', 30, 'Specialist', 'Scheduled', 'Dementia progression assessment. Family member should accompany patient.', NULL, NULL, 0, NULL, '2026-03-12 17:32:57'),
(3, 3, 2, 3, 'Emergency COPD Follow-up', '2026-03-14 20:32:57', 30, 'Follow-up', 'Scheduled', 'Urgent follow-up for COPD exacerbation. Review O2 saturation trends.', NULL, NULL, 0, NULL, '2026-03-12 17:32:57'),
(4, 4, 6, 6, '0', '2026-03-20 09:00:00', 30, 'Checkup', 'Scheduled', 'please avail', NULL, NULL, 1, NULL, '2026-03-13 07:09:06');

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE `backup_logs` (
  `id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `size_bytes` bigint(20) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `caregiver_transfers`
--

CREATE TABLE `caregiver_transfers` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `from_caregiver_id` int(11) DEFAULT NULL,
  `to_caregiver_id` int(11) NOT NULL,
  `transferred_by` int(11) NOT NULL,
  `transfer_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_uploads`
--

CREATE TABLE `chat_uploads` (
  `id` int(11) NOT NULL,
  `message_id` int(11) DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discharge_records`
--

CREATE TABLE `discharge_records` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `discharged_by` int(11) NOT NULL,
  `discharge_date` date NOT NULL,
  `discharge_reason` text DEFAULT NULL,
  `discharge_summary` text DEFAULT NULL,
  `discharge_condition` enum('Good','Fair','Poor','Critical') DEFAULT 'Fair',
  `follow_up_date` date DEFAULT NULL,
  `follow_up_notes` text DEFAULT NULL,
  `is_readmission` tinyint(1) DEFAULT 0,
  `readmission_date` date DEFAULT NULL,
  `readmission_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `discharge_summaries`
--

CREATE TABLE `discharge_summaries` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `admission_date` date DEFAULT NULL,
  `discharge_date` date DEFAULT NULL,
  `primary_diagnosis` text DEFAULT NULL,
  `treatment_summary` text DEFAULT NULL,
  `medications_on_discharge` text DEFAULT NULL,
  `follow_up_instructions` text DEFAULT NULL,
  `condition_on_discharge` enum('Improved','Stable','Critical','Deceased','Transferred') DEFAULT 'Stable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `elderly`
--

CREATE TABLE `elderly` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `blood_type` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  `address` text DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `discharge_date` date DEFAULT NULL,
  `discharge_reason` text DEFAULT NULL,
  `discharge_summary` text DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `assigned_doctor_id` int(11) DEFAULT NULL,
  `assigned_caregiver_id` int(11) DEFAULT NULL,
  `family_user_id` int(11) DEFAULT NULL,
  `status` enum('Active','Stable','Critical','Discharged') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `elderly`
--

INSERT INTO `elderly` (`id`, `full_name`, `date_of_birth`, `gender`, `profile_photo`, `blood_type`, `address`, `room_number`, `admission_date`, `discharge_date`, `discharge_reason`, `discharge_summary`, `medical_conditions`, `allergies`, `weight`, `height`, `emergency_contact_name`, `emergency_contact_phone`, `assigned_doctor_id`, `assigned_caregiver_id`, `family_user_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Grace Njeri Kamau', '1948-03-15', 'Female', NULL, 'O+', 'Meru Town, Kenya', 'A101', '2024-01-10', NULL, NULL, NULL, 'Hypertension, Type 2 Diabetes, Mild Arthritis', 'Penicillin', NULL, NULL, 'Peter Kamau', '+254700100004', 2, 3, 4, 'Stable', '2026-03-12 17:32:56', '2026-03-12 17:32:56'),
(2, 'John Muthee Kariuki', '1942-07-22', 'Male', NULL, 'B+', 'Isiolo Road, Kenya', 'B205', '2024-02-05', NULL, NULL, NULL, 'Cardiovascular Disease, Early Dementia', 'Sulfa drugs', NULL, NULL, 'Jane Kariuki', '+254711000001', 2, 3, NULL, 'Active', '2026-03-12 17:32:56', '2026-03-12 17:32:56'),
(3, 'Rose Wambua Kinyua', '1950-11-08', 'Female', NULL, 'A+', 'Nkubu, Meru County', 'A103', '2024-03-01', NULL, NULL, NULL, 'COPD, Hypertension, Osteoporosis', 'None known', NULL, NULL, 'Samuel Kinyua', '+254722000002', 2, 3, NULL, 'Critical', '2026-03-12 17:32:56', '2026-03-12 17:32:56'),
(4, 'lilian jerono', '1966-06-12', 'Female', 'patients/69b30d89ded80_1773342089.jpg', 'B+', 'Meru', 'A1', '2026-03-12', NULL, NULL, NULL, 'diabetic, hypertension', 'food alergies', 60.00, 160.00, 'simon waweru', '+254746506853', 6, 7, 8, 'Active', '2026-03-12 19:01:29', '2026-03-14 13:32:53');

-- --------------------------------------------------------

--
-- Table structure for table `email_notifications`
--

CREATE TABLE `email_notifications` (
  `id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `recipient_email` varchar(150) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `type` enum('alert','appointment','medication','report','general') DEFAULT 'general',
  `is_sent` tinyint(1) DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `error_msg` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_queue`
--

CREATE TABLE `email_queue` (
  `id` int(11) NOT NULL,
  `to_email` varchar(150) NOT NULL,
  `to_name` varchar(150) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `attempts` tinyint(4) DEFAULT 0,
  `scheduled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `family_observations`
--

CREATE TABLE `family_observations` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `submitted_by` int(11) NOT NULL,
  `observation_type` enum('Physical','Behavioral','Emotional','Medication','Other') DEFAULT 'Other',
  `urgency` enum('Low','Medium','High','Emergency') DEFAULT 'Low',
  `observation` text NOT NULL,
  `doctor_response` text DEFAULT NULL,
  `caregiver_response` text DEFAULT NULL,
  `is_reviewed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `family_visits`
--

CREATE TABLE `family_visits` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `family_user_id` int(11) NOT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time DEFAULT NULL,
  `duration_mins` int(11) DEFAULT NULL,
  `visitor_names` text DEFAULT NULL,
  `patient_mood` enum('Happy','Sad','Anxious','Confused','Calm','Irritable','Neutral') DEFAULT 'Neutral',
  `observations` text DEFAULT NULL,
  `concerns` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `meal_plans`
--

CREATE TABLE `meal_plans` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `plan_date` date NOT NULL,
  `breakfast` text DEFAULT NULL,
  `lunch` text DEFAULT NULL,
  `dinner` text DEFAULT NULL,
  `snacks` text DEFAULT NULL,
  `dietary_notes` text DEFAULT NULL,
  `calories_target` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `meal_plans`
--

INSERT INTO `meal_plans` (`id`, `elderly_id`, `created_by`, `plan_date`, `breakfast`, `lunch`, `dinner`, `snacks`, `dietary_notes`, `calories_target`, `created_at`) VALUES
(1, 1, 2, '2026-03-12', 'Oatmeal porridge with low-fat milk, 1 banana, Green tea (unsweetened)', 'Brown rice (small), steamed vegetables, grilled tilapia, Water', 'Ugali (small), sukuma wiki with tomatoes, boiled egg, Herbal tea', 'Low-sugar yogurt (3pm), Apple (5pm)', 'Diabetic-friendly diet. Low sodium (<1500mg/day). Avoid refined sugars. High fiber foods recommended.', 1800, '2026-03-12 17:32:57'),
(2, 2, 2, '2026-03-12', 'Whole grain toast, scrambled eggs, Orange juice (small), Warm milk', 'Rice, chicken stew (low sodium), green salad, Water', 'Chapati (1 piece), lean meat stew, steamed broccoli', 'Avocado (3pm), Nuts (5pm)', 'Low sodium, heart-healthy diet. Omega-3 rich foods. Antioxidants for brain health. Ensure adequate hydration.', 2000, '2026-03-12 17:32:57'),
(3, 3, 2, '2026-03-12', 'Soft porridge, mashed banana, Warm water with honey', 'Soft cooked rice, fish soup, mashed potatoes', 'Soft ugali, well-cooked vegetables, chicken broth', 'Yogurt (3pm), Soft fruits (5pm)', 'Easy-to-eat soft foods due to breathing difficulties. High protein for muscle maintenance. Avoid gas-producing foods. Small frequent meals.', 1600, '2026-03-12 17:32:57'),
(4, 4, 6, '2026-03-15', 'Oatmeal with sliced banana, almond milk, and a sprinkle of cinnamon (300 calories, 30g carbs, 10g protein)', 'Grilled tilapia with roasted vegetables (broccoli, carrots, bell peppers) and a side of brown rice (400 calories, 40g carbs, 35g protein)', 'Sukuma wiki (stir-fried greens) with beans, served with a small portion of ugali (400 calories, 60g carbs, 20g protein)', 'Carrot sticks with low-fat peanut butter (100 calories, 5g carbs, 4g protein)', 'Foods to avoid: Highsodium foods (processed meats, canned goods) due to hypertension.\r\n Highsugar foods (sweetened beverages, desserts) due to diabetes.\r\n Foods high in saturated and trans fats (fried foods, baked goods) to manage cholesterol levels.\r\n Leafy greens in large quantities due to potential interaction with medications like warfarin, although not currently prescribed, it&#039;s essential to be cautious with any future prescriptions.', 800, '2026-03-15 14:34:20'),
(5, 4, 6, '2026-03-16', 'Oatmeal with sliced banana, low-fat milk, and a sprinkle of cinnamon (300 calories, 30g carbs, 10g protein)', 'Grilled tilapia with roasted vegetables (broccoli, carrots, green beans) and a side of brown rice (400 calories, 40g carbs, 35g protein)', 'Lentil soup with whole grain bread (500 calories, 60g carbs, 20g protein)', 'Carrot sticks with hummus (100 calories, 5g carbs, 2g protein)', '', 3005, '2026-03-16 09:04:41');

-- --------------------------------------------------------

--
-- Table structure for table `medications`
--

CREATE TABLE `medications` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `prescribed_by` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `dosage` varchar(80) DEFAULT NULL,
  `frequency` varchar(80) DEFAULT NULL,
  `route` enum('Oral','Injection','Topical','Inhaled','IV','Other') DEFAULT 'Oral',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `reminder_time` time DEFAULT NULL,
  `reminder_enabled` tinyint(1) DEFAULT 0,
  `reminder_times` varchar(255) DEFAULT NULL,
  `next_reminder_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medications`
--

INSERT INTO `medications` (`id`, `elderly_id`, `prescribed_by`, `name`, `dosage`, `frequency`, `route`, `start_date`, `end_date`, `instructions`, `reminder_time`, `reminder_enabled`, `reminder_times`, `next_reminder_at`, `is_active`, `created_at`) VALUES
(1, 1, 2, 'Amlodipine', '5mg', 'Once daily (morning)', 'Oral', '2024-01-10', NULL, 'Take with or without food in the morning', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(2, 1, 2, 'Metformin', '500mg', 'Twice daily with meals', 'Oral', '2024-01-10', NULL, 'Take with breakfast and dinner', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(3, 1, 2, 'Aspirin', '75mg', 'Once daily', 'Oral', '2024-01-10', NULL, 'Take after breakfast', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(4, 2, 2, 'Atorvastatin', '20mg', 'Once daily at bedtime', 'Oral', '2024-02-05', NULL, 'Take at bedtime for best effect', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(5, 2, 2, 'Donepezil', '10mg', 'Once daily at bedtime', 'Oral', '2024-02-05', NULL, 'Take at bedtime. Report any unusual behavior', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(6, 2, 2, 'Ramipril', '5mg', 'Once daily', 'Oral', '2024-02-05', NULL, 'Take in the morning. Monitor BP regularly', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(7, 3, 2, 'Salbutamol Inhaler', '100mcg/puff', '2 puffs as needed', 'Inhaled', '2024-03-01', NULL, 'Use during shortness of breath. Max 8 puffs/day', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(8, 3, 2, 'Prednisolone', '10mg', 'Once daily (morning)', 'Oral', '2024-03-01', NULL, 'Take with food. Do not stop abruptly', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(9, 3, 2, 'Amlodipine', '10mg', 'Once daily', 'Oral', '2024-03-01', NULL, 'Monitor BP twice daily', NULL, 0, NULL, NULL, 1, '2026-03-12 17:32:57'),
(10, 4, 6, 'metforming', '500mg', 'daily', 'Oral', '2026-03-12', '2026-03-30', 'take after every meal', NULL, 0, NULL, NULL, 1, '2026-03-12 19:04:36'),
(11, 4, 6, 'Gliclazide', '80mg', '', 'Oral', '2026-03-15', NULL, '', NULL, 0, NULL, NULL, 1, '2026-03-15 14:17:59'),
(12, 4, 6, 'Atenolol', '25mg', '', 'Oral', '2026-03-15', NULL, '', NULL, 0, NULL, NULL, 1, '2026-03-15 14:17:59'),
(13, 4, 6, 'Gliclazide', '80mg', '', 'Oral', '2026-03-15', NULL, '', NULL, 0, NULL, NULL, 1, '2026-03-15 14:33:00'),
(14, 4, 6, 'Atenolol', '25mg', '', 'Oral', '2026-03-15', NULL, '', NULL, 0, NULL, NULL, 1, '2026-03-15 14:33:00'),
(15, 4, 6, 'Gliclazide', '80mg', '', 'Oral', '2026-03-15', NULL, '', NULL, 0, NULL, NULL, 1, '2026-03-15 14:33:13'),
(16, 4, 6, 'Atenolol', '25mg', '', 'Oral', '2026-03-15', NULL, '', NULL, 0, NULL, NULL, 1, '2026-03-15 14:33:13');

-- --------------------------------------------------------

--
-- Table structure for table `medication_logs`
--

CREATE TABLE `medication_logs` (
  `id` int(11) NOT NULL,
  `medication_id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `administered_by` int(11) NOT NULL,
  `status` enum('given','missed','refused','late') DEFAULT 'given',
  `notes` text DEFAULT NULL,
  `given_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medication_logs`
--

INSERT INTO `medication_logs` (`id`, `medication_id`, `elderly_id`, `administered_by`, `status`, `notes`, `given_at`) VALUES
(1, 10, 4, 7, 'given', NULL, '2026-03-14 13:33:41'),
(2, 15, 4, 7, 'given', NULL, '2026-03-15 14:36:43');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `attachment_type` enum('image','file') DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `attachment`, `attachment_type`, `is_read`, `sent_at`) VALUES
(1, 3, 2, 'Dr. Mwangi, good morning. Mrs. Grace Njeri blood pressure was slightly elevated this morning at 135/88. Should I adjust her morning medication timing?', NULL, NULL, 1, '2026-03-12 17:32:57'),
(2, 2, 3, 'Good morning Mary. Thank you for the update. Please ensure she takes Amlodipine at exactly 8am and reduce salt in her meals today. Monitor BP again at 2pm and report back.', NULL, NULL, 1, '2026-03-12 17:32:57'),
(3, 3, 2, 'Noted Doctor. Will do. Also, Mr. John Muthee refused his evening medications again. He was very agitated. What should I do?', NULL, NULL, 0, '2026-03-12 17:32:57'),
(4, 4, 2, 'Good afternoon Doctor. This is Peter Kamau, Grace Njeri is my mother. How is she doing? We are coming to visit this Saturday. Can we meet with you?', NULL, NULL, 0, '2026-03-12 17:32:57'),
(5, 2, 4, 'Good afternoon Mr. Peter. Your mother is doing well overall. Her diabetes is under good control. Saturday visit is welcome - please come at 10am and we can have a proper discussion.', NULL, NULL, 0, '2026-03-12 17:32:57'),
(6, 5, 6, 'check that patient', 'chat/69b31cf994868_1773346041.jpg', 'image', 1, '2026-03-12 20:07:21'),
(7, 5, 6, 'treat him', NULL, NULL, 1, '2026-03-12 20:08:20'),
(8, 7, 8, 'hello your patient is healthy', 'chat/69b567e4d02f2_1773496292.jpg', 'image', 1, '2026-03-14 13:51:32');

-- --------------------------------------------------------

--
-- Table structure for table `notification_preferences`
--

CREATE TABLE `notification_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email_alerts` tinyint(1) DEFAULT 1,
  `email_appointments` tinyint(1) DEFAULT 1,
  `email_medications` tinyint(1) DEFAULT 1,
  `email_reports` tinyint(1) DEFAULT 0,
  `alert_critical_only` tinyint(1) DEFAULT 0,
  `daily_summary` tinyint(1) DEFAULT 0,
  `language` enum('en','sw') DEFAULT 'en',
  `dark_mode` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_preferences`
--

INSERT INTO `notification_preferences` (`id`, `user_id`, `email_alerts`, `email_appointments`, `email_medications`, `email_reports`, `alert_critical_only`, `daily_summary`, `language`, `dark_mode`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, 0, 0, 0, 'en', 0, '2026-03-12 17:34:53', '2026-03-12 17:34:53'),
(2, 3, 1, 1, 1, 0, 0, 0, 'en', 0, '2026-03-12 17:34:53', '2026-03-12 17:34:53'),
(3, 2, 1, 1, 1, 0, 0, 0, 'en', 0, '2026-03-12 17:34:53', '2026-03-12 17:34:53'),
(4, 4, 1, 1, 1, 0, 0, 0, 'en', 0, '2026-03-12 17:34:53', '2026-03-12 17:34:53');

-- --------------------------------------------------------

--
-- Table structure for table `progress_notes`
--

CREATE TABLE `progress_notes` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `caregiver_id` int(11) NOT NULL,
  `mood` enum('Happy','Sad','Anxious','Confused','Calm','Irritable','Neutral') DEFAULT 'Neutral',
  `activity_level` enum('Active','Moderate','Low','Bedridden') DEFAULT 'Moderate',
  `appetite` enum('Good','Fair','Poor','None') DEFAULT 'Good',
  `sleep_quality` enum('Good','Fair','Poor','Insomnia') DEFAULT 'Good',
  `pain_level` tinyint(4) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `progress_notes`
--

INSERT INTO `progress_notes` (`id`, `elderly_id`, `caregiver_id`, `mood`, `activity_level`, `appetite`, `sleep_quality`, `pain_level`, `notes`, `created_at`) VALUES
(1, 1, 3, 'Happy', 'Moderate', 'Good', 'Good', 2, 'Patient was cheerful and talkative today. Completed morning walk in the garden. Ate full meals. BP check at 8am was 118/75 - normal. Evening BP 122/78 - also normal. Complained of mild knee pain.', '2026-03-12 17:32:57'),
(2, 2, 3, 'Confused', 'Low', 'Fair', 'Poor', 3, 'Patient showed signs of confusion in the afternoon. Did not recognize daughter during visit. Refused lunch initially but ate half portion. Slept poorly - woke up 3 times. BP elevated at 152/93. Doctor notified.', '2026-03-12 17:32:57'),
(3, 3, 3, 'Anxious', 'Bedridden', 'Poor', 'Poor', 5, 'Significant respiratory distress noted during morning routine. Salbutamol inhaler administered - partial relief. SpO2 dropped to 91% at 10am, notified doctor immediately. Patient anxious and struggling to breathe. Eating very little.', '2026-03-12 17:32:57');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `generated_by` int(11) NOT NULL,
  `report_type` varchar(80) DEFAULT 'Health Summary',
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `elderly_id`, `generated_by`, `report_type`, `period_start`, `period_end`, `content`, `created_at`) VALUES
(1, 4, 6, 'Comprehensive Health Report', '2026-03-12', '2026-03-12', NULL, '2026-03-12 19:09:09'),
(2, 4, 6, 'Comprehensive Health Report', '2026-03-12', '2026-03-12', NULL, '2026-03-12 19:09:19'),
(3, 4, 6, 'Comprehensive Health Report', '2026-03-14', '2026-03-14', NULL, '2026-03-14 13:44:10');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role` enum('admin','doctor','caregiver','family') NOT NULL,
  `permission` varchar(100) NOT NULL,
  `permission_label` varchar(150) DEFAULT NULL,
  `is_granted` tinyint(1) DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role`, `permission`, `permission_label`, `is_granted`, `updated_by`, `updated_at`) VALUES
(1, 'doctor', 'view_vitals', NULL, 1, NULL, '2026-03-12 17:34:52'),
(2, 'doctor', 'record_vitals', NULL, 1, NULL, '2026-03-12 17:34:52'),
(3, 'doctor', 'view_medications', NULL, 1, NULL, '2026-03-12 17:34:52'),
(4, 'doctor', 'prescribe_medications', NULL, 1, NULL, '2026-03-12 17:34:52'),
(5, 'doctor', 'view_reports', NULL, 1, NULL, '2026-03-12 17:34:52'),
(6, 'doctor', 'generate_reports', NULL, 1, NULL, '2026-03-12 17:34:52'),
(7, 'doctor', 'view_all_patients', NULL, 1, NULL, '2026-03-12 17:34:52'),
(8, 'doctor', 'manage_appointments', NULL, 1, NULL, '2026-03-12 17:34:52'),
(9, 'doctor', 'view_analytics', NULL, 1, NULL, '2026-03-12 17:34:52'),
(10, 'doctor', 'discharge_patient', NULL, 1, NULL, '2026-03-12 17:34:52'),
(11, 'doctor', 'transfer_caregiver', NULL, 1, NULL, '2026-03-12 17:34:52'),
(12, 'caregiver', 'view_vitals', NULL, 1, NULL, '2026-03-12 17:34:52'),
(13, 'caregiver', 'record_vitals', NULL, 1, NULL, '2026-03-12 17:34:52'),
(14, 'caregiver', 'view_medications', NULL, 1, NULL, '2026-03-12 17:34:52'),
(15, 'caregiver', 'record_medications', NULL, 1, NULL, '2026-03-12 17:34:52'),
(16, 'caregiver', 'view_reports', NULL, 0, NULL, '2026-03-12 17:34:52'),
(17, 'caregiver', 'progress_notes', NULL, 1, NULL, '2026-03-12 17:34:52'),
(18, 'caregiver', 'manage_appointments', NULL, 1, NULL, '2026-03-12 17:34:52'),
(19, 'caregiver', 'link_family', NULL, 1, NULL, '2026-03-12 17:34:52'),
(20, 'family', 'view_vitals', NULL, 1, NULL, '2026-03-12 17:34:52'),
(21, 'family', 'view_medications', NULL, 1, NULL, '2026-03-12 17:34:52'),
(22, 'family', 'view_reports', NULL, 1, NULL, '2026-03-12 17:34:52'),
(23, 'family', 'submit_observations', NULL, 1, NULL, '2026-03-12 17:34:52'),
(24, 'family', 'view_appointments', NULL, 1, NULL, '2026-03-12 17:34:52'),
(25, 'family', 'visit_log', NULL, 1, NULL, '2026-03-12 17:34:52'),
(26, 'admin', 'manage_users', NULL, 1, NULL, '2026-03-12 17:34:52'),
(27, 'admin', 'view_logs', NULL, 1, NULL, '2026-03-12 17:34:52'),
(28, 'admin', 'backup_system', NULL, 1, NULL, '2026-03-12 17:34:52'),
(29, 'admin', 'manage_permissions', NULL, 1, NULL, '2026-03-12 17:34:52'),
(30, 'admin', 'view_all', NULL, 1, NULL, '2026-03-12 17:34:52'),
(61, 'doctor', 'manage_medications', 'Manage Medications', 1, NULL, '2026-03-12 18:46:09'),
(62, 'caregiver', 'log_medications', 'Log Medication Administration', 1, NULL, '2026-03-12 18:46:09'),
(63, 'caregiver', 'view_appointments', 'View Appointments', 1, NULL, '2026-03-12 18:46:09'),
(64, 'family', 'log_visits', 'Log Visits', 1, NULL, '2026-03-12 18:46:09'),
(65, 'family', 'chat', 'Send Messages', 1, NULL, '2026-03-12 18:46:09'),
(84, 'doctor', 'export_data', NULL, 1, NULL, '2026-03-12 18:46:31'),
(85, 'caregiver', 'view_patients', NULL, 1, NULL, '2026-03-12 18:46:31'),
(86, 'caregiver', 'write_progress_notes', NULL, 1, NULL, '2026-03-12 18:46:31'),
(87, 'caregiver', 'export_data', NULL, 0, NULL, '2026-03-12 18:46:31'),
(88, 'caregiver', 'discharge_patient', NULL, 0, NULL, '2026-03-12 18:46:31'),
(89, 'family', 'view_health_data', NULL, 1, NULL, '2026-03-12 18:46:31'),
(90, 'family', 'export_data', NULL, 0, NULL, '2026-03-12 18:46:31');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_label` varchar(200) DEFAULT NULL,
  `setting_group` varchar(80) DEFAULT 'general',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_label`, `setting_group`, `updated_at`) VALUES
(1, 'smtp_host', 'smtp.gmail.com', 'SMTP Host', 'email', '2026-03-12 18:46:10'),
(2, 'smtp_port', '587', 'SMTP Port', 'email', '2026-03-12 18:46:10'),
(3, 'smtp_user', '', 'SMTP Username/Email', 'email', '2026-03-12 18:46:10'),
(4, 'smtp_pass', '', 'SMTP Password/App Password', 'email', '2026-03-12 18:46:10'),
(5, 'smtp_from_name', 'ElderCare Pro', 'From Name', 'email', '2026-03-12 18:46:10'),
(6, 'email_alerts_enabled', '1', 'Enable Email Alerts', 'email', '2026-03-12 18:46:10'),
(7, 'email_appointments_enabled', '1', 'Enable Appointment Reminders', 'email', '2026-03-12 18:46:10'),
(8, 'email_meds_enabled', '1', 'Enable Medication Reminders', 'email', '2026-03-12 18:46:10'),
(9, 'backup_enabled', '1', 'Enable Auto Backup', 'backup', '2026-03-12 18:46:10'),
(10, 'backup_path', 'backups/', 'Backup Directory', 'backup', '2026-03-12 18:46:10'),
(11, 'backup_frequency', 'daily', 'Backup Frequency', 'backup', '2026-03-12 18:46:10'),
(12, 'backup_last_run', '', 'Last Backup Run', 'backup', '2026-03-12 18:46:10'),
(13, 'site_name', 'ElderCare Pro', 'Site Name', 'general', '2026-03-12 18:46:10'),
(14, 'site_language', 'en', 'Default Language', 'general', '2026-03-12 18:46:10'),
(15, 'appointment_reminder_hours', '24', 'Appointment Reminder Hours Before', 'email', '2026-03-12 18:46:10'),
(16, 'system_name', 'ElderCare Pro', NULL, 'general', '2026-03-12 18:46:31'),
(17, 'system_tagline', 'Smarter Elderly Care', NULL, 'general', '2026-03-12 18:46:31'),
(18, 'backup_schedule', 'daily', NULL, 'backup', '2026-03-12 18:46:31'),
(19, 'backup_time', '02:00', NULL, 'backup', '2026-03-12 18:46:31'),
(20, 'backup_retain', '7', NULL, 'backup', '2026-03-12 18:46:31');

-- --------------------------------------------------------

--
-- Table structure for table `treatments`
--

CREATE TABLE `treatments` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `diagnosis` text DEFAULT NULL,
  `treatment_plan` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `status` enum('Ongoing','Completed','Pending','Cancelled') DEFAULT 'Ongoing',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `treatments`
--

INSERT INTO `treatments` (`id`, `elderly_id`, `doctor_id`, `title`, `diagnosis`, `treatment_plan`, `notes`, `follow_up_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'Hypertension & Diabetes Management', 'Stage 1 Hypertension with Type 2 Diabetes Mellitus', 'Continue current antihypertensive (Amlodipine 5mg) and metformin therapy. Low-sodium, low-sugar diet. Regular BP monitoring twice daily. Exercise 30 min/day as tolerated. HbA1c check in 3 months.', 'Patient responding well to current regimen. Good medication compliance.', '2026-04-11', 'Ongoing', '2026-03-12 17:32:57', '2026-03-12 17:32:57'),
(2, 2, 2, 'Cardiovascular & Cognitive Care', 'Coronary Artery Disease with Early-Stage Vascular Dementia', 'Cardiac medications as prescribed. Cognitive stimulation exercises. Structured daily routine. Fall prevention measures. Family counseling on dementia management. Monthly neurology consultation.', 'Family has been educated on dementia care techniques. Environment safety check completed.', '2026-03-26', 'Ongoing', '2026-03-12 17:32:57', '2026-03-12 17:32:57'),
(3, 3, 2, 'COPD Exacerbation Management', 'Moderate-to-Severe COPD with Acute Exacerbation', 'Bronchodilator therapy (Salbutamol inhaler PRN). Short-course prednisolone. Pulmonary physiotherapy twice daily. Supplemental O2 if SpO2 <92%. Monitor O2 saturation 4-hourly. Smoking cessation if applicable.', 'Patient in critical condition. Requires close monitoring every 4 hours.', '2026-03-19', 'Ongoing', '2026-03-12 17:32:57', '2026-03-12 17:32:57'),
(4, 4, 6, 'hypertension management', 'we found she is diabetic', 'testing, drug prescription', '', '2026-03-20', 'Ongoing', '2026-03-12 19:04:03', '2026-03-12 19:04:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','doctor','caregiver','family') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `address` text DEFAULT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `language` enum('en','sw') DEFAULT 'en',
  `dark_mode` tinyint(1) DEFAULT 0,
  `notify_alerts` tinyint(1) DEFAULT 1,
  `notify_appointments` tinyint(1) DEFAULT 1,
  `notify_messages` tinyint(1) DEFAULT 1,
  `notify_vitals` tinyint(1) DEFAULT 1,
  `notify_medications` tinyint(1) DEFAULT 1,
  `access_code` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `phone`, `gender`, `address`, `specialization`, `profile_photo`, `language`, `dark_mode`, `notify_alerts`, `notify_appointments`, `notify_messages`, `notify_vitals`, `notify_medications`, `access_code`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'System Administrator', 'admin@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'admin', '+254700100001', NULL, NULL, NULL, NULL, 'en', 0, 1, 1, 1, 1, 1, 'ADMIN2024', 1, '2026-03-12 17:32:56', NULL),
(2, 'Dr. James Mwangi', 'doctor@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'doctor', '+254700100002', NULL, NULL, 'Geriatric Medicine', NULL, 'en', 0, 1, 1, 1, 1, 1, 'DOC2024', 1, '2026-03-12 17:32:56', NULL),
(3, 'Mary Wanjiku', 'caregiver@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'caregiver', '+254700100003', NULL, NULL, NULL, NULL, 'en', 0, 1, 1, 1, 1, 1, 'CARE2024', 1, '2026-03-12 17:32:56', NULL),
(4, 'Peter Kamau', 'family@eldercare.com', '$2y$10$TKh8H1.PfkBH8A.1bOjFve0iVhC5C4yVXbYHdH5NfYCFMqPTRqfGm', 'family', '+254700100004', NULL, NULL, NULL, NULL, 'en', 0, 1, 1, 1, 1, 1, NULL, 1, '2026-03-12 17:32:56', NULL),
(5, 'admin', 'admin@gmail.com', '$2y$10$vm6XCfTVG5Nb0sVdjzJdk.RntFDwSk.PiEjYcytLqlR2IZCMqC3uC', 'admin', '+254734672951', NULL, NULL, '', NULL, 'sw', 0, 1, 1, 1, 1, 1, 'ADMIN2024', 1, '2026-03-12 18:50:30', '2026-03-14 14:08:18'),
(6, 'Doctor', 'doctor@gmail.com', '$2y$10$mCQgOmOEqkyLnFaGSD9LqOPreo3ocx6GEGLWqiU2BdaBTTt1aK9vm', 'doctor', '+254746508764', NULL, NULL, 'Medicine', NULL, 'sw', 0, 1, 1, 1, 1, 1, 'DOC2024', 1, '2026-03-12 18:55:00', '2026-03-16 09:00:20'),
(7, 'caregiver', 'caregiver@gmail.com', '$2y$10$nRbYR7ov7wCxfqOoPwCZNutRBw8pX5yCbiarLBIZs6sahwpoYSWeG', 'caregiver', '+254746506354', NULL, NULL, '', NULL, 'en', 0, 1, 1, 1, 1, 1, 'CARE2024', 1, '2026-03-12 18:57:00', '2026-03-15 14:50:28'),
(8, 'family', 'family@gmail.com', '$2y$10$1CFWdE8UyEtLDg1.FwRZFe3Ny/iWyTNSugr.LQYKm6dfnySRBWnXq', 'family', '+254746672951', NULL, NULL, '', NULL, 'en', 0, 1, 1, 1, 1, 1, '', 1, '2026-03-12 18:58:02', '2026-03-15 14:49:28');

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `dark_mode` tinyint(1) DEFAULT 0,
  `language` enum('en','sw') DEFAULT 'en',
  `notify_email_alerts` tinyint(1) DEFAULT 1,
  `notify_email_appointments` tinyint(1) DEFAULT 1,
  `notify_email_medications` tinyint(1) DEFAULT 1,
  `notify_critical_only` tinyint(1) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `visit_logs`
--

CREATE TABLE `visit_logs` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `visitor_id` int(11) NOT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time DEFAULT NULL,
  `duration_mins` int(11) DEFAULT NULL,
  `patient_mood` enum('Happy','Sad','Anxious','Confused','Calm','Tired','Other') DEFAULT 'Calm',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vitals`
--

CREATE TABLE `vitals` (
  `id` int(11) NOT NULL,
  `elderly_id` int(11) NOT NULL,
  `recorded_by` int(11) NOT NULL,
  `bp_systolic` int(11) DEFAULT NULL,
  `bp_diastolic` int(11) DEFAULT NULL,
  `heart_rate` int(11) DEFAULT NULL,
  `glucose_level` decimal(6,2) DEFAULT NULL,
  `temperature` decimal(4,2) DEFAULT NULL,
  `oxygen_saturation` int(11) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `bmi` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `alert_level` enum('normal','warning','critical') DEFAULT 'normal',
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vitals`
--

INSERT INTO `vitals` (`id`, `elderly_id`, `recorded_by`, `bp_systolic`, `bp_diastolic`, `heart_rate`, `glucose_level`, `temperature`, `oxygen_saturation`, `weight`, `height`, `bmi`, `notes`, `alert_level`, `recorded_at`) VALUES
(1, 1, 3, 118, 75, 72, 105.50, 36.80, 98, 62.50, NULL, NULL, NULL, 'normal', '2026-03-12 17:32:56'),
(2, 1, 3, 135, 88, 88, 145.00, 37.10, 97, 62.50, NULL, NULL, NULL, 'warning', '2026-03-12 17:32:56'),
(3, 1, 3, 122, 78, 75, 112.00, 36.90, 99, 62.30, NULL, NULL, NULL, 'normal', '2026-03-12 17:32:56'),
(4, 1, 3, 128, 80, 78, 118.00, 36.70, 98, 62.00, NULL, NULL, NULL, 'normal', '2026-03-12 17:32:56'),
(5, 2, 3, 155, 95, 95, 180.00, 37.50, 94, 75.00, NULL, NULL, NULL, 'critical', '2026-03-12 17:32:56'),
(6, 2, 3, 148, 92, 90, 165.50, 37.20, 96, 75.00, NULL, NULL, NULL, 'warning', '2026-03-12 17:32:56'),
(7, 2, 3, 150, 90, 88, 158.00, 37.30, 95, 74.80, NULL, NULL, NULL, 'warning', '2026-03-12 17:32:56'),
(8, 3, 3, 140, 85, 82, 125.00, 36.60, 92, 58.00, NULL, NULL, NULL, 'warning', '2026-03-12 17:32:56'),
(9, 3, 3, 145, 88, 85, 130.00, 36.80, 91, 57.80, NULL, NULL, NULL, 'critical', '2026-03-12 17:32:56'),
(10, 3, 3, 138, 84, 80, 120.00, 36.50, 93, 58.20, NULL, NULL, NULL, 'warning', '2026-03-12 17:32:56'),
(11, 4, 6, 100, 70, 55, 80.00, 37.00, 90, 60.00, NULL, NULL, 'weight loss', 'warning', '2026-03-12 19:06:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `alerts`
--
ALTER TABLE `alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `vital_id` (`vital_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `scheduled_by` (`scheduled_by`);

--
-- Indexes for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `caregiver_transfers`
--
ALTER TABLE `caregiver_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `to_caregiver_id` (`to_caregiver_id`),
  ADD KEY `transferred_by` (`transferred_by`);

--
-- Indexes for table `chat_uploads`
--
ALTER TABLE `chat_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `message_id` (`message_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `discharge_records`
--
ALTER TABLE `discharge_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `discharged_by` (`discharged_by`);

--
-- Indexes for table `discharge_summaries`
--
ALTER TABLE `discharge_summaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `elderly`
--
ALTER TABLE `elderly`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_doctor_id` (`assigned_doctor_id`),
  ADD KEY `assigned_caregiver_id` (`assigned_caregiver_id`),
  ADD KEY `family_user_id` (`family_user_id`);

--
-- Indexes for table `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recipient_id` (`recipient_id`);

--
-- Indexes for table `email_queue`
--
ALTER TABLE `email_queue`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `family_observations`
--
ALTER TABLE `family_observations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `submitted_by` (`submitted_by`);

--
-- Indexes for table `family_visits`
--
ALTER TABLE `family_visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `family_user_id` (`family_user_id`);

--
-- Indexes for table `meal_plans`
--
ALTER TABLE `meal_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `medications`
--
ALTER TABLE `medications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `prescribed_by` (`prescribed_by`);

--
-- Indexes for table `medication_logs`
--
ALTER TABLE `medication_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medication_id` (`medication_id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `administered_by` (`administered_by`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `notification_preferences`
--
ALTER TABLE `notification_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `progress_notes`
--
ALTER TABLE `progress_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `caregiver_id` (`caregiver_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_perm` (`role`,`permission`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `treatments`
--
ALTER TABLE `treatments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `visit_logs`
--
ALTER TABLE `visit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `visitor_id` (`visitor_id`);

--
-- Indexes for table `vitals`
--
ALTER TABLE `vitals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `elderly_id` (`elderly_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `alerts`
--
ALTER TABLE `alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `backup_logs`
--
ALTER TABLE `backup_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `caregiver_transfers`
--
ALTER TABLE `caregiver_transfers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_uploads`
--
ALTER TABLE `chat_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discharge_records`
--
ALTER TABLE `discharge_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `discharge_summaries`
--
ALTER TABLE `discharge_summaries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `elderly`
--
ALTER TABLE `elderly`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `email_notifications`
--
ALTER TABLE `email_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_queue`
--
ALTER TABLE `email_queue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `family_observations`
--
ALTER TABLE `family_observations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `family_visits`
--
ALTER TABLE `family_visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `meal_plans`
--
ALTER TABLE `meal_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `medications`
--
ALTER TABLE `medications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `medication_logs`
--
ALTER TABLE `medication_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notification_preferences`
--
ALTER TABLE `notification_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `progress_notes`
--
ALTER TABLE `progress_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `treatments`
--
ALTER TABLE `treatments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `user_preferences`
--
ALTER TABLE `user_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `visit_logs`
--
ALTER TABLE `visit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vitals`
--
ALTER TABLE `vitals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `alerts`
--
ALTER TABLE `alerts`
  ADD CONSTRAINT `alerts_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `alerts_ibfk_2` FOREIGN KEY (`vital_id`) REFERENCES `vitals` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`scheduled_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD CONSTRAINT `backup_logs_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `caregiver_transfers`
--
ALTER TABLE `caregiver_transfers`
  ADD CONSTRAINT `caregiver_transfers_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `caregiver_transfers_ibfk_2` FOREIGN KEY (`to_caregiver_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `caregiver_transfers_ibfk_3` FOREIGN KEY (`transferred_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `chat_uploads`
--
ALTER TABLE `chat_uploads`
  ADD CONSTRAINT `chat_uploads_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `chat_uploads_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `discharge_records`
--
ALTER TABLE `discharge_records`
  ADD CONSTRAINT `discharge_records_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discharge_records_ibfk_2` FOREIGN KEY (`discharged_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `discharge_summaries`
--
ALTER TABLE `discharge_summaries`
  ADD CONSTRAINT `discharge_summaries_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discharge_summaries_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `elderly`
--
ALTER TABLE `elderly`
  ADD CONSTRAINT `elderly_ibfk_1` FOREIGN KEY (`assigned_doctor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `elderly_ibfk_2` FOREIGN KEY (`assigned_caregiver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `elderly_ibfk_3` FOREIGN KEY (`family_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD CONSTRAINT `email_notifications_ibfk_1` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `family_observations`
--
ALTER TABLE `family_observations`
  ADD CONSTRAINT `family_observations_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `family_observations_ibfk_2` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `family_visits`
--
ALTER TABLE `family_visits`
  ADD CONSTRAINT `family_visits_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `family_visits_ibfk_2` FOREIGN KEY (`family_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `meal_plans`
--
ALTER TABLE `meal_plans`
  ADD CONSTRAINT `meal_plans_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `meal_plans_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `medications`
--
ALTER TABLE `medications`
  ADD CONSTRAINT `medications_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medications_ibfk_2` FOREIGN KEY (`prescribed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `medication_logs`
--
ALTER TABLE `medication_logs`
  ADD CONSTRAINT `medication_logs_ibfk_1` FOREIGN KEY (`medication_id`) REFERENCES `medications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medication_logs_ibfk_2` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medication_logs_ibfk_3` FOREIGN KEY (`administered_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_preferences`
--
ALTER TABLE `notification_preferences`
  ADD CONSTRAINT `notification_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `progress_notes`
--
ALTER TABLE `progress_notes`
  ADD CONSTRAINT `progress_notes_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `progress_notes_ibfk_2` FOREIGN KEY (`caregiver_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `treatments`
--
ALTER TABLE `treatments`
  ADD CONSTRAINT `treatments_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `treatments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `user_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `visit_logs`
--
ALTER TABLE `visit_logs`
  ADD CONSTRAINT `visit_logs_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `visit_logs_ibfk_2` FOREIGN KEY (`visitor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vitals`
--
ALTER TABLE `vitals`
  ADD CONSTRAINT `vitals_ibfk_1` FOREIGN KEY (`elderly_id`) REFERENCES `elderly` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vitals_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
