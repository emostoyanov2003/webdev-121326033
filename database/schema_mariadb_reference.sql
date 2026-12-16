-- MariaDB 11.8 reference schema, generated from all seven migrations; no personal records.
-- Use Laravel migrations for installation.
/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_api_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `browser_session` varchar(128) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_api_sessions_token_hash_unique` (`token_hash`),
  KEY `english_api_sessions_user_id_foreign` (`user_id`),
  KEY `english_api_sessions_browser_session_index` (`browser_session`),
  KEY `english_api_sessions_expires_at_index` (`expires_at`),
  CONSTRAINT `english_api_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `english_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_children` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `kindergarten_id` bigint(20) unsigned NOT NULL,
  `kindergarten_group_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `surname` varchar(150) NOT NULL,
  `last_name` varchar(150) NOT NULL,
  `kindergarten` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `parent_name` varchar(150) NOT NULL,
  `parent_surname` varchar(150) NOT NULL,
  `parent_last_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(255) NOT NULL,
  `money_to_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_unique_child_year` (`user_id`,`academic_year`,`name`,`surname`,`last_name`),
  KEY `english_children_kindergarten_id_foreign` (`kindergarten_id`),
  KEY `english_children_kindergarten_group_id_foreign` (`kindergarten_group_id`),
  KEY `english_children_cohort` (`academic_year`,`kindergarten_id`,`kindergarten_group_id`),
  CONSTRAINT `english_children_kindergarten_group_id_foreign` FOREIGN KEY (`kindergarten_group_id`) REFERENCES `english_kindergarten_groups` (`id`),
  CONSTRAINT `english_children_kindergarten_id_foreign` FOREIGN KEY (`kindergarten_id`) REFERENCES `english_kindergartens` (`id`),
  CONSTRAINT `english_children_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `english_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_enrollment_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `surname` varchar(150) NOT NULL,
  `last_name` varchar(150) NOT NULL,
  `requested_kindergarten` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `parent_name` varchar(150) NOT NULL,
  `parent_surname` varchar(150) NOT NULL,
  `parent_last_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `child_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `english_enrollment_requests_user_id_foreign` (`user_id`),
  KEY `english_enrollment_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `english_enrollment_requests_child_id_foreign` (`child_id`),
  KEY `english_enrollment_year_status` (`academic_year`,`status`),
  CONSTRAINT `english_enrollment_requests_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `english_children` (`id`) ON DELETE SET NULL,
  CONSTRAINT `english_enrollment_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `english_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `english_enrollment_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `english_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_kindergarten_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kindergarten_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_kg_group_unique` (`kindergarten_id`,`name`),
  CONSTRAINT `english_kindergarten_groups_kindergarten_id_foreign` FOREIGN KEY (`kindergarten_id`) REFERENCES `english_kindergartens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_kindergarten_teacher` (
  `kindergarten_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`kindergarten_id`,`teacher_id`),
  KEY `english_kindergarten_teacher_teacher_id_foreign` (`teacher_id`),
  CONSTRAINT `english_kindergarten_teacher_kindergarten_id_foreign` FOREIGN KEY (`kindergarten_id`) REFERENCES `english_kindergartens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `english_kindergarten_teacher_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `english_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_kindergartens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_kindergartens_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_monthly_fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `child_id` bigint(20) unsigned NOT NULL,
  `period` date NOT NULL,
  `standard_count` int(10) unsigned NOT NULL,
  `double_count` int(10) unsigned NOT NULL,
  `total_units` int(10) unsigned NOT NULL,
  `unit_price_cents` bigint(20) unsigned NOT NULL,
  `discount_percent` tinyint(3) unsigned NOT NULL,
  `amount_cents` bigint(20) unsigned NOT NULL,
  `paid_cents` bigint(20) unsigned NOT NULL DEFAULT 0,
  `notified_at` timestamp NULL DEFAULT NULL,
  `reminded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_fee_child_period` (`child_id`,`period`),
  CONSTRAINT `english_monthly_fees_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `english_children` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_payment_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `monthly_fee_id` bigint(20) unsigned NOT NULL,
  `amount_cents` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_payment_fee_unique` (`payment_id`,`monthly_fee_id`),
  KEY `english_payment_allocations_monthly_fee_id_foreign` (`monthly_fee_id`),
  CONSTRAINT `english_payment_allocations_monthly_fee_id_foreign` FOREIGN KEY (`monthly_fee_id`) REFERENCES `english_monthly_fees` (`id`),
  CONSTRAINT `english_payment_allocations_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `english_payments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_payment_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `child_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `gateway_order` varchar(6) DEFAULT NULL,
  `terminal` varchar(8) NOT NULL,
  `nonce` varchar(32) NOT NULL,
  `gateway_mode` varchar(12) NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'EUR',
  `status` enum('pending','paid','failed','review') NOT NULL DEFAULT 'pending',
  `rrn` varchar(12) DEFAULT NULL,
  `int_ref` varchar(16) DEFAULT NULL,
  `response_code` varchar(16) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `stripe_session_id` varchar(255) DEFAULT NULL,
  `stripe_checkout_url` varchar(2048) DEFAULT NULL,
  `stripe_payment_intent_id` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_payment_orders_nonce_unique` (`nonce`),
  UNIQUE KEY `english_payment_orders_gateway_order_unique` (`gateway_order`),
  UNIQUE KEY `english_payment_orders_stripe_session_id_unique` (`stripe_session_id`),
  UNIQUE KEY `english_payment_orders_stripe_payment_intent_id_unique` (`stripe_payment_intent_id`),
  KEY `english_payment_orders_user_id_foreign` (`user_id`),
  KEY `english_orders_child_status` (`child_id`,`status`),
  CONSTRAINT `english_payment_orders_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `english_children` (`id`),
  CONSTRAINT `english_payment_orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `english_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `child_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `recorded_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `payment_order_id` bigint(20) unsigned DEFAULT NULL,
  `payment_reference` varchar(100) NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'EUR',
  `unallocated_cents` bigint(20) unsigned NOT NULL DEFAULT 0,
  `payment_method` enum('stripe','cash','pos') NOT NULL,
  `gateway_mode` varchar(12) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'paid',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `stripe_session_id` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_payments_payment_reference_unique` (`payment_reference`),
  UNIQUE KEY `english_payments_payment_order_id_unique` (`payment_order_id`),
  UNIQUE KEY `english_payments_stripe_session_id_unique` (`stripe_session_id`),
  KEY `english_payments_user_id_foreign` (`user_id`),
  KEY `english_payments_recorded_by_user_id_foreign` (`recorded_by_user_id`),
  KEY `english_payments_child_date` (`child_id`,`created_at`),
  CONSTRAINT `english_payments_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `english_children` (`id`),
  CONSTRAINT `english_payments_payment_order_id_foreign` FOREIGN KEY (`payment_order_id`) REFERENCES `english_payment_orders` (`id`),
  CONSTRAINT `english_payments_recorded_by_user_id_foreign` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `english_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `english_payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `english_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `surname` varchar(150) NOT NULL,
  `last_name` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','user') NOT NULL DEFAULT 'user',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `google_subject` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_users_email_unique` (`email`),
  UNIQUE KEY `english_users_google_subject_unique` (`google_subject`),
  KEY `english_users_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_visit_deletion_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `visit_id` bigint(20) unsigned DEFAULT NULL,
  `pending_key` varchar(64) DEFAULT NULL,
  `child_id` bigint(20) unsigned NOT NULL,
  `child_name` varchar(150) NOT NULL,
  `child_surname` varchar(150) NOT NULL,
  `child_last_name` varchar(150) NOT NULL,
  `kindergarten` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `visit_date` date NOT NULL,
  `visit_type` varchar(16) NOT NULL,
  `visit_units` tinyint(3) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_visit_deletion_requests_pending_key_unique` (`pending_key`),
  KEY `english_visit_deletion_requests_visit_id_foreign` (`visit_id`),
  KEY `english_visit_deletion_requests_child_id_foreign` (`child_id`),
  KEY `english_visit_deletion_requests_teacher_id_foreign` (`teacher_id`),
  KEY `english_visit_deletion_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `english_delete_year_status` (`academic_year`,`status`),
  CONSTRAINT `english_visit_deletion_requests_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `english_children` (`id`),
  CONSTRAINT `english_visit_deletion_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `english_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `english_visit_deletion_requests_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `english_users` (`id`),
  CONSTRAINT `english_visit_deletion_requests_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `english_visits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `english_visits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `child_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `present` tinyint(1) NOT NULL DEFAULT 1,
  `visit_type` enum('standard','double') NOT NULL DEFAULT 'standard',
  `visit_units` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `english_visit_child_date` (`child_id`,`date`),
  KEY `english_visits_teacher_id_foreign` (`teacher_id`),
  KEY `english_visits_date_present` (`date`,`present`),
  CONSTRAINT `english_visits_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `english_children` (`id`),
  CONSTRAINT `english_visits_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `english_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

