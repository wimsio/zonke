-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 18, 2026 at 05:30 PM
-- Server version: 11.4.14-MariaDB-cll-lve
-- PHP Version: 8.2.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `zonke_RwDec1_5122_026Db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_access`
--

CREATE TABLE `admin_access` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `access_role` enum('owner','admin','moderator','support','content','auditor','none') NOT NULL DEFAULT 'none',
  `changed_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--

CREATE TABLE `attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `storage_key` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `original_name` varchar(180) NOT NULL,
  `media_type` varchar(100) NOT NULL,
  `byte_size` bigint(20) UNSIGNED NOT NULL,
  `sha256` binary(32) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attachment_checks`
--

CREATE TABLE `attachment_checks` (
  `attachment_id` bigint(20) UNSIGNED NOT NULL,
  `scan_status` enum('basic','clean') NOT NULL,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_events`
--

CREATE TABLE `audit_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `event_type` varchar(100) NOT NULL,
  `resource_type` varchar(80) NOT NULL,
  `resource_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `auth_tokens`
--

CREATE TABLE `auth_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `purpose` enum('verify','reset') NOT NULL,
  `token_hash` binary(32) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bids`
--

CREATE TABLE `bids` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `freelancer_id` bigint(20) UNSIGNED NOT NULL,
  `proposal` text NOT NULL,
  `amount_minor` bigint(20) UNSIGNED NOT NULL,
  `days` smallint(5) UNSIGNED NOT NULL,
  `status` enum('pending','withdrawn','accepted','rejected') NOT NULL DEFAULT 'pending',
  `shortlisted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `content_pages`
--

CREATE TABLE `content_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `slug` varchar(120) NOT NULL,
  `title` varchar(180) NOT NULL,
  `body` mediumtext NOT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `buyer_id` bigint(20) UNSIGNED NOT NULL,
  `freelancer_id` bigint(20) UNSIGNED NOT NULL,
  `blocked_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `education`
--

CREATE TABLE `education` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `institution` varchar(160) NOT NULL,
  `qualification` varchar(160) NOT NULL,
  `period` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_outbox`
--

CREATE TABLE `email_outbox` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipient` varchar(254) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `body` text NOT NULL,
  `status` enum('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `available_at` datetime NOT NULL DEFAULT current_timestamp(),
  `leased_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `buyer_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `budget_minor` bigint(20) UNSIGNED NOT NULL,
  `currency` char(3) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT 'USD',
  `deadline` date DEFAULT NULL,
  `status` enum('draft','pending','open','rejected','hired','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_invitations`
--

CREATE TABLE `job_invitations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `freelancer_id` bigint(20) UNSIGNED NOT NULL,
  `message` varchar(1000) NOT NULL,
  `status` enum('pending','accepted','declined','revoked') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `responded_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_skills`
--

CREATE TABLE `job_skills` (
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `skill_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `market_job_details`
--

CREATE TABLE `market_job_details` (
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `work_mode` enum('remote','hybrid','onsite','flexible') NOT NULL DEFAULT 'flexible',
  `experience` enum('any','entry','intermediate','expert') NOT NULL DEFAULT 'any',
  `location` varchar(120) NOT NULL DEFAULT '',
  `proposal_deadline` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `market_profiles`
--

CREATE TABLE `market_profiles` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `hourly_minor` bigint(20) UNSIGNED DEFAULT NULL,
  `availability` enum('available','limited','unavailable') NOT NULL DEFAULT 'available',
  `experience_years` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversation_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `message_attachments`
--

CREATE TABLE `message_attachments` (
  `message_id` bigint(20) UNSIGNED NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL,
  `storage_key` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `original_name` varchar(180) NOT NULL,
  `media_type` varchar(100) NOT NULL,
  `byte_size` bigint(20) UNSIGNED NOT NULL,
  `sha256` binary(32) NOT NULL,
  `scan_status` enum('basic','clean') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mfa_recovery_codes`
--

CREATE TABLE `mfa_recovery_codes` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `code_hash` binary(32) NOT NULL,
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `milestones`
--

CREATE TABLE `milestones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `amount_minor` bigint(20) UNSIGNED NOT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('planned','submitted','changes_requested','accepted') NOT NULL DEFAULT 'planned',
  `submission` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `milestone_activity`
--

CREATE TABLE `milestone_activity` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `milestone_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` enum('submitted','changes_requested','accepted') NOT NULL,
  `note` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `milestone_plans`
--

CREATE TABLE `milestone_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `proposed_by` bigint(20) UNSIGNED NOT NULL,
  `plan_json` text NOT NULL,
  `status` enum('pending','accepted','declined','withdrawn') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `body` varchar(500) NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `portfolios`
--

CREATE TABLE `portfolios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `link` varchar(512) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `profile_avatars`
--

CREATE TABLE `profile_avatars` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `jpeg` mediumblob NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `bid_id` bigint(20) UNSIGNED NOT NULL,
  `buyer_id` bigint(20) UNSIGNED NOT NULL,
  `freelancer_id` bigint(20) UNSIGNED NOT NULL,
  `amount_minor` bigint(20) UNSIGNED NOT NULL,
  `currency` char(3) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `status` enum('unfunded','active','submitted','changes_requested','completed','disputed','cancelled') NOT NULL DEFAULT 'unfunded',
  `payment_mode` enum('sandbox','escrow') NOT NULL DEFAULT 'sandbox',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project_disputes`
--

CREATE TABLE `project_disputes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `opened_by` bigint(20) UNSIGNED NOT NULL,
  `reason` text NOT NULL,
  `resolution` text DEFAULT NULL,
  `status` enum('open','resolved') NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rate_limits`
--

CREATE TABLE `rate_limits` (
  `bucket` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `hits` int(10) UNSIGNED NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `reviewer_id` bigint(20) UNSIGNED NOT NULL,
  `subject_id` bigint(20) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `saved_jobs`
--

CREATE TABLE `saved_jobs` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schema_migrations`
--

CREATE TABLE `schema_migrations` (
  `version` varchar(80) NOT NULL,
  `checksum` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `state` enum('applying','applied') NOT NULL,
  `applied_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `secure_mail_queue`
--

CREATE TABLE `secure_mail_queue` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipient` varchar(254) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `body_box` mediumblob DEFAULT NULL,
  `status` enum('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `available_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `leased_until` datetime DEFAULT NULL,
  `lease_id` char(32) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `result_code` varchar(40) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `skills`
--

CREATE TABLE `skills` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_replies`
--

CREATE TABLE `support_replies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(180) NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trial_activity`
--

CREATE TABLE `trial_activity` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `trial_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `note` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trial_details`
--

CREATE TABLE `trial_details` (
  `trial_id` bigint(20) UNSIGNED NOT NULL,
  `deadline` date DEFAULT NULL,
  `amount_minor` bigint(20) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trial_tasks`
--

CREATE TABLE `trial_tasks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bid_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `submission` text DEFAULT NULL,
  `status` enum('offered','accepted','submitted','completed','cancelled','disputed') NOT NULL DEFAULT 'offered',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role` enum('buyer','freelancer','admin','owner') NOT NULL,
  `email` varchar(254) NOT NULL,
  `username` varchar(40) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `display_name` varchar(120) NOT NULL,
  `headline` varchar(160) NOT NULL DEFAULT '',
  `bio` text DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT '',
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `email_verified_at` datetime DEFAULT NULL,
  `session_version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_mfa`
--

CREATE TABLE `user_mfa` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `secret_box` varbinary(512) NOT NULL,
  `last_step` bigint(20) NOT NULL DEFAULT -1,
  `enabled_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_skills`
--

CREATE TABLE `user_skills` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `skill_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallet_test_invoices`
--

CREATE TABLE `wallet_test_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `recipient` varchar(180) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `recipient_credential` char(56) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payer_credential` char(56) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `lovelace` bigint(20) UNSIGNED NOT NULL,
  `issued_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `tx_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `block_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `confirmations` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('open','observed','confirmed','review','cancelled') NOT NULL DEFAULT 'open',
  `result_code` varchar(40) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL DEFAULT 'not_checked',
  `checked_at` datetime DEFAULT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallet_test_links`
--

CREATE TABLE `wallet_test_links` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `address` varchar(180) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payment_credential` char(56) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `verified_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z62_ads`
--

CREATE TABLE `z62_ads` (
  `slot` tinyint(3) UNSIGNED NOT NULL,
  `sponsor` varchar(45) NOT NULL,
  `headline` varchar(75) NOT NULL,
  `destination` varchar(512) NOT NULL,
  `expires` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z62_clips`
--

CREATE TABLE `z62_clips` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('job','talent') NOT NULL,
  `target` bigint(20) UNSIGNED NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL,
  `filename` char(32) NOT NULL,
  `state` enum('pending','live') DEFAULT 'pending',
  `created` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z62_contacts`
--

CREATE TABLE `z62_contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sender` varchar(90) NOT NULL,
  `reply_email` varchar(254) NOT NULL,
  `subject` varchar(120) NOT NULL,
  `body` text NOT NULL,
  `closed` tinyint(4) NOT NULL DEFAULT 0,
  `created` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z63_campaigns`
--

CREATE TABLE `z63_campaigns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `advertiser` bigint(20) UNSIGNED NOT NULL,
  `slot` tinyint(3) UNSIGNED NOT NULL,
  `package_id` int(10) UNSIGNED NOT NULL,
  `package_name` varchar(48) NOT NULL,
  `days_count` smallint(5) UNSIGNED NOT NULL,
  `price_minor` bigint(20) UNSIGNED NOT NULL,
  `sponsor` varchar(60) NOT NULL,
  `headline` varchar(100) NOT NULL,
  `destination` varchar(512) NOT NULL,
  `asset` char(32) NOT NULL,
  `media_kind` varchar(8) NOT NULL,
  `state` varchar(16) NOT NULL DEFAULT 'pending',
  `submitted` bigint(20) UNSIGNED NOT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(500) NOT NULL DEFAULT '',
  `paid_by` bigint(20) UNSIGNED DEFAULT NULL,
  `receipt` varchar(80) DEFAULT NULL,
  `starts` bigint(20) UNSIGNED DEFAULT NULL,
  `ends` bigint(20) UNSIGNED DEFAULT NULL,
  `refund_ref` varchar(80) DEFAULT NULL,
  `refunded_at` bigint(20) UNSIGNED DEFAULT NULL,
  `stopped_at` bigint(20) UNSIGNED DEFAULT NULL,
  `impressions` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `clicks` bigint(20) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z63_packages`
--

CREATE TABLE `z63_packages` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(48) NOT NULL,
  `days_count` smallint(5) UNSIGNED NOT NULL,
  `price_minor` bigint(20) UNSIGNED NOT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z63_slots`
--

CREATE TABLE `z63_slots` (
  `slot` tinyint(3) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z64_orders`
--

CREATE TABLE `z64_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purpose` varchar(12) NOT NULL,
  `target` bigint(20) UNSIGNED NOT NULL,
  `uid` bigint(20) UNSIGNED NOT NULL,
  `price_minor` bigint(20) UNSIGNED NOT NULL,
  `rail` varchar(12) NOT NULL,
  `payer` varchar(128) NOT NULL,
  `pay_to` varchar(128) NOT NULL,
  `units` bigint(20) UNSIGNED NOT NULL,
  `issued` bigint(20) UNSIGNED NOT NULL,
  `expires` bigint(20) UNSIGNED NOT NULL,
  `resource_url` varchar(512) NOT NULL,
  `requirements_json` text NOT NULL,
  `state` varchar(16) NOT NULL DEFAULT 'quoted',
  `draft_json` text DEFAULT NULL,
  `body_hex` text DEFAULT NULL,
  `body_hash` char(64) DEFAULT NULL,
  `wallet_hex` varchar(114) DEFAULT NULL,
  `nonce` varchar(90) DEFAULT NULL,
  `signed_cbor` text DEFAULT NULL,
  `tx_hash` char(64) DEFAULT NULL,
  `lease_until` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `checked` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `message` varchar(100) NOT NULL DEFAULT '',
  `settled` bigint(20) UNSIGNED DEFAULT NULL,
  `ticket` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z65_escrows`
--

CREATE TABLE `z65_escrows` (
  `project_id` bigint(20) UNSIGNED NOT NULL,
  `buyer_id` bigint(20) UNSIGNED NOT NULL,
  `freelancer_id` bigint(20) UNSIGNED NOT NULL,
  `policy` char(56) NOT NULL,
  `seed` varchar(80) NOT NULL,
  `plan_json` mediumtext NOT NULL,
  `state` varchar(20) NOT NULL DEFAULT 'prepared',
  `tx_hash` char(64) DEFAULT NULL,
  `output_index` int(10) UNSIGNED DEFAULT NULL,
  `created_at` bigint(20) UNSIGNED NOT NULL,
  `checked_at` bigint(20) UNSIGNED DEFAULT NULL,
  `block_hash` char(64) DEFAULT NULL,
  `refund_hash` char(64) DEFAULT NULL,
  `refund_block` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z76_card_orders`
--

CREATE TABLE `z76_card_orders` (
  `ref` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `uid` bigint(20) UNSIGNED NOT NULL,
  `purpose` enum('ad','milestone') NOT NULL,
  `target` bigint(20) UNSIGNED NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `provider` enum('stripe','paystack') NOT NULL,
  `remote_id` varchar(180) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `state` enum('created','pending','paid','failed','review') NOT NULL DEFAULT 'created',
  `created` bigint(20) UNSIGNED NOT NULL,
  `settled` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z76_slot_images`
--

CREATE TABLE `z76_slot_images` (
  `slot` tinyint(3) UNSIGNED NOT NULL,
  `asset` char(32) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `z761_job_holds`
--

CREATE TABLE `z761_job_holds` (
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `mode_name` enum('suspended','deleted') NOT NULL,
  `previous_status` varchar(20) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `changed_at` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zk_alert_preferences74`
--

CREATE TABLE `zk_alert_preferences74` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `email_on` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `dashboard_on` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zk_evidence71`
--

CREATE TABLE `zk_evidence71` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('selfie','identity','residence') NOT NULL,
  `payload` mediumblob NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zk_identity71`
--

CREATE TABLE `zk_identity71` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `contact_box` blob DEFAULT NULL,
  `stage` enum('basic','pending','approved','changes') NOT NULL DEFAULT 'basic',
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `submitted_at` datetime DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `feedback` varchar(160) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zk_job_alerts74`
--

CREATE TABLE `zk_job_alerts74` (
  `job_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `dashboard_due` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `mail_state` enum('waiting','queued','off','skipped') NOT NULL,
  `mail_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zk_setup71`
--

CREATE TABLE `zk_setup71` (
  `id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `zk_talent_categories73`
--

CREATE TABLE `zk_talent_categories73` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_access`
--
ALTER TABLE `admin_access`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `attachments`
--
ALTER TABLE `attachments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `storage_key` (`storage_key`),
  ADD KEY `owner_id` (`owner_id`),
  ADD KEY `idx_attachment` (`project_id`,`id`);

--
-- Indexes for table `attachment_checks`
--
ALTER TABLE `attachment_checks`
  ADD PRIMARY KEY (`attachment_id`);

--
-- Indexes for table `audit_events`
--
ALTER TABLE `audit_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_event` (`event_type`,`id`),
  ADD KEY `idx_audit_actor` (`actor_id`,`id`);

--
-- Indexes for table `auth_tokens`
--
ALTER TABLE `auth_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `idx_token_user` (`user_id`,`purpose`,`expires_at`);

--
-- Indexes for table `bids`
--
ALTER TABLE `bids`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bid` (`job_id`,`freelancer_id`),
  ADD KEY `idx_bids_job` (`job_id`,`status`,`id`),
  ADD KEY `idx_bids_user` (`freelancer_id`,`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_categories` (`parent_id`,`active`,`name`);

--
-- Indexes for table `content_pages`
--
ALTER TABLE `content_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pair` (`buyer_id`,`freelancer_id`),
  ADD KEY `blocked_by` (`blocked_by`),
  ADD KEY `idx_conv_buyer` (`buyer_id`,`updated_at`),
  ADD KEY `idx_conv_freelancer` (`freelancer_id`,`updated_at`);

--
-- Indexes for table `education`
--
ALTER TABLE `education`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_education_user` (`user_id`,`id`);

--
-- Indexes for table `email_outbox`
--
ALTER TABLE `email_outbox`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_outbox` (`status`,`available_at`,`id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_jobs_public` (`status`,`id`),
  ADD KEY `idx_jobs_category` (`status`,`category_id`,`id`),
  ADD KEY `idx_jobs_buyer` (`buyer_id`,`id`);
ALTER TABLE `jobs` ADD FULLTEXT KEY `ft_jobs` (`title`,`description`);

--
-- Indexes for table `job_invitations`
--
ALTER TABLE `job_invitations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_market_invite` (`job_id`,`freelancer_id`),
  ADD KEY `idx_market_invite_recipient` (`freelancer_id`,`status`,`id`);

--
-- Indexes for table `job_skills`
--
ALTER TABLE `job_skills`
  ADD PRIMARY KEY (`job_id`,`skill_id`),
  ADD KEY `idx_job_skill` (`skill_id`,`job_id`);

--
-- Indexes for table `market_job_details`
--
ALTER TABLE `market_job_details`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `idx_market_job_close` (`proposal_deadline`,`job_id`),
  ADD KEY `idx_market_job_mode` (`work_mode`,`experience`,`job_id`);

--
-- Indexes for table `market_profiles`
--
ALTER TABLE `market_profiles`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `idx_market_availability` (`availability`,`hourly_minor`,`user_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `idx_messages` (`conversation_id`,`id`),
  ADD KEY `idx_unread` (`conversation_id`,`read_at`,`sender_id`);

--
-- Indexes for table `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD PRIMARY KEY (`message_id`),
  ADD UNIQUE KEY `uq_market_message_storage` (`storage_key`),
  ADD KEY `idx_market_message_owner` (`owner_id`);

--
-- Indexes for table `mfa_recovery_codes`
--
ALTER TABLE `mfa_recovery_codes`
  ADD PRIMARY KEY (`user_id`,`code_hash`);

--
-- Indexes for table `milestones`
--
ALTER TABLE `milestones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_milestone_project` (`project_id`,`id`);

--
-- Indexes for table `milestone_activity`
--
ALTER TABLE `milestone_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_market_milestone_activity` (`milestone_id`,`id`),
  ADD KEY `idx_market_milestone_actor` (`actor_id`);

--
-- Indexes for table `milestone_plans`
--
ALTER TABLE `milestone_plans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_market_plan_project` (`project_id`,`status`,`id`),
  ADD KEY `idx_market_plan_actor` (`proposed_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notify` (`user_id`,`id`),
  ADD KEY `idx_notify_unread` (`user_id`,`read_at`);

--
-- Indexes for table `portfolios`
--
ALTER TABLE `portfolios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_portfolio_user` (`user_id`,`active`,`id`);

--
-- Indexes for table `profile_avatars`
--
ALTER TABLE `profile_avatars`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `job_id` (`job_id`),
  ADD UNIQUE KEY `bid_id` (`bid_id`),
  ADD KEY `idx_projects_buyer` (`buyer_id`,`id`),
  ADD KEY `idx_projects_freelancer` (`freelancer_id`,`id`);

--
-- Indexes for table `project_disputes`
--
ALTER TABLE `project_disputes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `project_id` (`project_id`),
  ADD KEY `opened_by` (`opened_by`),
  ADD KEY `idx_dispute_status` (`status`,`id`);

--
-- Indexes for table `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`bucket`),
  ADD KEY `idx_rate_expiry` (`expires_at`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_review` (`project_id`,`reviewer_id`),
  ADD KEY `reviewer_id` (`reviewer_id`),
  ADD KEY `idx_reviews_subject` (`subject_id`,`id`);

--
-- Indexes for table `saved_jobs`
--
ALTER TABLE `saved_jobs`
  ADD PRIMARY KEY (`user_id`,`job_id`),
  ADD KEY `idx_market_saved_job` (`job_id`);

--
-- Indexes for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `secure_mail_queue`
--
ALTER TABLE `secure_mail_queue`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_secure_mail_ready` (`status`,`available_at`,`id`),
  ADD KEY `idx_secure_mail_expiry` (`expires_at`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `skills`
--
ALTER TABLE `skills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `support_replies`
--
ALTER TABLE `support_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `idx_reply` (`ticket_id`,`id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ticket_user` (`user_id`,`id`),
  ADD KEY `idx_ticket_status` (`status`,`id`);

--
-- Indexes for table `trial_activity`
--
ALTER TABLE `trial_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_market_trial_activity` (`trial_id`,`id`),
  ADD KEY `idx_market_trial_actor` (`actor_id`);

--
-- Indexes for table `trial_details`
--
ALTER TABLE `trial_details`
  ADD PRIMARY KEY (`trial_id`);

--
-- Indexes for table `trial_tasks`
--
ALTER TABLE `trial_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_task_bid` (`bid_id`,`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_role_status` (`role`,`status`,`email_verified_at`,`id`);

--
-- Indexes for table `user_mfa`
--
ALTER TABLE `user_mfa`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_skills`
--
ALTER TABLE `user_skills`
  ADD PRIMARY KEY (`user_id`,`skill_id`),
  ADD KEY `idx_skill_user` (`skill_id`,`user_id`);

--
-- Indexes for table `wallet_test_invoices`
--
ALTER TABLE `wallet_test_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wti_recipient` (`recipient_credential`),
  ADD UNIQUE KEY `uq_wti_hash` (`tx_hash`),
  ADD KEY `idx_wti_user` (`user_id`,`id`);

--
-- Indexes for table `wallet_test_links`
--
ALTER TABLE `wallet_test_links`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_wallet_test_credential` (`payment_credential`);

--
-- Indexes for table `z62_ads`
--
ALTER TABLE `z62_ads`
  ADD PRIMARY KEY (`slot`);

--
-- Indexes for table `z62_clips`
--
ALTER TABLE `z62_clips`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `target_clip` (`kind`,`target`),
  ADD KEY `owner_id` (`owner_id`),
  ADD KEY `state` (`state`,`id`);

--
-- Indexes for table `z62_contacts`
--
ALTER TABLE `z62_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `closed` (`closed`,`id`);

--
-- Indexes for table `z63_campaigns`
--
ALTER TABLE `z63_campaigns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt` (`receipt`),
  ADD UNIQUE KEY `refund_ref` (`refund_ref`),
  ADD KEY `advertiser` (`advertiser`,`id`),
  ADD KEY `slot` (`slot`,`state`,`ends`),
  ADD KEY `state` (`state`,`id`);

--
-- Indexes for table `z63_packages`
--
ALTER TABLE `z63_packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `z63_slots`
--
ALTER TABLE `z63_slots`
  ADD PRIMARY KEY (`slot`);

--
-- Indexes for table `z64_orders`
--
ALTER TABLE `z64_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `body_hash` (`body_hash`),
  ADD UNIQUE KEY `tx_hash` (`tx_hash`),
  ADD UNIQUE KEY `ticket` (`ticket`),
  ADD KEY `purpose` (`purpose`,`target`,`id`),
  ADD KEY `state` (`state`,`checked`),
  ADD KEY `uid` (`uid`,`id`);

--
-- Indexes for table `z65_escrows`
--
ALTER TABLE `z65_escrows`
  ADD PRIMARY KEY (`project_id`),
  ADD UNIQUE KEY `policy` (`policy`),
  ADD UNIQUE KEY `seed` (`seed`),
  ADD UNIQUE KEY `tx_hash` (`tx_hash`),
  ADD UNIQUE KEY `refund_hash` (`refund_hash`),
  ADD KEY `state` (`state`,`checked_at`);

--
-- Indexes for table `z76_card_orders`
--
ALTER TABLE `z76_card_orders`
  ADD PRIMARY KEY (`ref`),
  ADD UNIQUE KEY `remote_ref` (`provider`,`remote_id`),
  ADD KEY `uid` (`uid`,`created`),
  ADD KEY `purpose` (`purpose`,`target`,`state`,`created`);

--
-- Indexes for table `z76_slot_images`
--
ALTER TABLE `z76_slot_images`
  ADD PRIMARY KEY (`slot`),
  ADD UNIQUE KEY `asset` (`asset`);

--
-- Indexes for table `z761_job_holds`
--
ALTER TABLE `z761_job_holds`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `mode_name` (`mode_name`,`job_id`);

--
-- Indexes for table `zk_alert_preferences74`
--
ALTER TABLE `zk_alert_preferences74`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `zk_evidence71`
--
ALTER TABLE `zk_evidence71`
  ADD PRIMARY KEY (`user_id`,`kind`);

--
-- Indexes for table `zk_identity71`
--
ALTER TABLE `zk_identity71`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `queue71` (`stage`,`submitted_at`,`user_id`);

--
-- Indexes for table `zk_job_alerts74`
--
ALTER TABLE `zk_job_alerts74`
  ADD PRIMARY KEY (`job_id`,`user_id`),
  ADD UNIQUE KEY `alert_mail74` (`mail_id`),
  ADD KEY `alert_wait74` (`mail_state`,`created_at`,`job_id`,`user_id`),
  ADD KEY `alert_member74` (`user_id`,`mail_state`);

--
-- Indexes for table `zk_setup71`
--
ALTER TABLE `zk_setup71`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `zk_talent_categories73`
--
ALTER TABLE `zk_talent_categories73`
  ADD PRIMARY KEY (`user_id`,`category_id`),
  ADD KEY `category_members73` (`category_id`,`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attachments`
--
ALTER TABLE `attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_events`
--
ALTER TABLE `audit_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `auth_tokens`
--
ALTER TABLE `auth_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bids`
--
ALTER TABLE `bids`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `content_pages`
--
ALTER TABLE `content_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `education`
--
ALTER TABLE `education`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_outbox`
--
ALTER TABLE `email_outbox`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_invitations`
--
ALTER TABLE `job_invitations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `milestones`
--
ALTER TABLE `milestones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `milestone_activity`
--
ALTER TABLE `milestone_activity`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `milestone_plans`
--
ALTER TABLE `milestone_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `portfolios`
--
ALTER TABLE `portfolios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project_disputes`
--
ALTER TABLE `project_disputes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `secure_mail_queue`
--
ALTER TABLE `secure_mail_queue`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `skills`
--
ALTER TABLE `skills`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_replies`
--
ALTER TABLE `support_replies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trial_activity`
--
ALTER TABLE `trial_activity`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trial_tasks`
--
ALTER TABLE `trial_tasks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `wallet_test_invoices`
--
ALTER TABLE `wallet_test_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `z62_clips`
--
ALTER TABLE `z62_clips`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `z62_contacts`
--
ALTER TABLE `z62_contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `z63_campaigns`
--
ALTER TABLE `z63_campaigns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `z63_packages`
--
ALTER TABLE `z63_packages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `z64_orders`
--
ALTER TABLE `z64_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_access`
--
ALTER TABLE `admin_access`
  ADD CONSTRAINT `admin_access_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attachments`
--
ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `attachments_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`);

--
-- Constraints for table `attachment_checks`
--
ALTER TABLE `attachment_checks`
  ADD CONSTRAINT `attachment_checks_ibfk_1` FOREIGN KEY (`attachment_id`) REFERENCES `attachments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_events`
--
ALTER TABLE `audit_events`
  ADD CONSTRAINT `audit_events_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `auth_tokens`
--
ALTER TABLE `auth_tokens`
  ADD CONSTRAINT `auth_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `bids`
--
ALTER TABLE `bids`
  ADD CONSTRAINT `bids_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`),
  ADD CONSTRAINT `bids_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `conversations_ibfk_3` FOREIGN KEY (`blocked_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `education`
--
ALTER TABLE `education`
  ADD CONSTRAINT `education_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `job_invitations`
--
ALTER TABLE `job_invitations`
  ADD CONSTRAINT `fk_market_invite_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`),
  ADD CONSTRAINT `fk_market_invite_user` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `job_skills`
--
ALTER TABLE `job_skills`
  ADD CONSTRAINT `job_skills_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`),
  ADD CONSTRAINT `job_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`);

--
-- Constraints for table `market_job_details`
--
ALTER TABLE `market_job_details`
  ADD CONSTRAINT `fk_market_job_details` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `market_profiles`
--
ALTER TABLE `market_profiles`
  ADD CONSTRAINT `fk_market_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD CONSTRAINT `fk_market_message_attachment` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`),
  ADD CONSTRAINT `fk_market_message_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `mfa_recovery_codes`
--
ALTER TABLE `mfa_recovery_codes`
  ADD CONSTRAINT `mfa_recovery_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `milestones`
--
ALTER TABLE `milestones`
  ADD CONSTRAINT `milestones_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`);

--
-- Constraints for table `milestone_activity`
--
ALTER TABLE `milestone_activity`
  ADD CONSTRAINT `fk_market_activity_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_market_activity_milestone` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`);

--
-- Constraints for table `milestone_plans`
--
ALTER TABLE `milestone_plans`
  ADD CONSTRAINT `fk_market_plan_actor` FOREIGN KEY (`proposed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_market_plan_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `portfolios`
--
ALTER TABLE `portfolios`
  ADD CONSTRAINT `portfolios_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `profile_avatars`
--
ALTER TABLE `profile_avatars`
  ADD CONSTRAINT `fk_market_avatar_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`),
  ADD CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`bid_id`) REFERENCES `bids` (`id`),
  ADD CONSTRAINT `projects_ibfk_3` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `projects_ibfk_4` FOREIGN KEY (`freelancer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `project_disputes`
--
ALTER TABLE `project_disputes`
  ADD CONSTRAINT `project_disputes_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`),
  ADD CONSTRAINT `project_disputes_ibfk_2` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `saved_jobs`
--
ALTER TABLE `saved_jobs`
  ADD CONSTRAINT `fk_market_saved_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_market_saved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_replies`
--
ALTER TABLE `support_replies`
  ADD CONSTRAINT `support_replies_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`),
  ADD CONSTRAINT `support_replies_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `trial_activity`
--
ALTER TABLE `trial_activity`
  ADD CONSTRAINT `fk_market_trial_activity` FOREIGN KEY (`trial_id`) REFERENCES `trial_tasks` (`id`),
  ADD CONSTRAINT `fk_market_trial_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `trial_details`
--
ALTER TABLE `trial_details`
  ADD CONSTRAINT `fk_market_trial_details` FOREIGN KEY (`trial_id`) REFERENCES `trial_tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `trial_tasks`
--
ALTER TABLE `trial_tasks`
  ADD CONSTRAINT `trial_tasks_ibfk_1` FOREIGN KEY (`bid_id`) REFERENCES `bids` (`id`);

--
-- Constraints for table `user_mfa`
--
ALTER TABLE `user_mfa`
  ADD CONSTRAINT `user_mfa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_skills`
--
ALTER TABLE `user_skills`
  ADD CONSTRAINT `user_skills_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`);

--
-- Constraints for table `wallet_test_invoices`
--
ALTER TABLE `wallet_test_invoices`
  ADD CONSTRAINT `fk_wti_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `wallet_test_links`
--
ALTER TABLE `wallet_test_links`
  ADD CONSTRAINT `fk_wtl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `zk_alert_preferences74`
--
ALTER TABLE `zk_alert_preferences74`
  ADD CONSTRAINT `zk_alert_preferences74_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `zk_evidence71`
--
ALTER TABLE `zk_evidence71`
  ADD CONSTRAINT `zk_evidence71_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `zk_identity71` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `zk_identity71`
--
ALTER TABLE `zk_identity71`
  ADD CONSTRAINT `zk_identity71_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `zk_job_alerts74`
--
ALTER TABLE `zk_job_alerts74`
  ADD CONSTRAINT `zk_job_alerts74_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `zk_job_alerts74_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `zk_talent_categories73`
--
ALTER TABLE `zk_talent_categories73`
  ADD CONSTRAINT `zk_talent_categories73_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `zk_talent_categories73_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
