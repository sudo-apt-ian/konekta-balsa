-- ============================================================
-- KONEKTA BALSA DATABASE SCHEMA (v2.0)
-- Floating Cottage Reservation, Lifeguard Schooling
-- & Research Management System — Kuya Jessie's Floating Houses
-- ============================================================
-- Database: konekta_balsa_db
-- Engine:   InnoDB (for FK support, row locking & transactions)
-- Charset:  utf8mb4 / utf8mb4_unicode_ci
-- Tables:   27 Normalized Tables
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+08:00";

DROP DATABASE IF EXISTS `konekta_balsa_db`;
CREATE DATABASE `konekta_balsa_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `konekta_balsa_db`;

-- ============================================================
-- TABLE 1: users
-- Core user table for all 5 roles.
-- ============================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','staff','guest','trainee','researcher') NOT NULL DEFAULT 'guest',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `email_verified_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `failed_login_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 2: trainee_profiles
-- 1:1 extended profile for lifeguard applicants/trainees.
-- ============================================================
CREATE TABLE `trainee_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `birthdate` DATE DEFAULT NULL,
  `sex` ENUM('male','female','prefer_not_to_say') DEFAULT NULL,
  `swimming_level` ENUM('beginner','intermediate','advanced','competitive') NOT NULL DEFAULT 'intermediate',
  `emergency_contact_name` VARCHAR(150) DEFAULT NULL,
  `emergency_contact_phone` VARCHAR(20) DEFAULT NULL,
  `medical_notes` TEXT DEFAULT NULL,
  `medical_clearance_path` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_trainee_profiles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 3: researcher_profiles
-- 1:1 extended academic profile for researchers/students.
-- ============================================================
CREATE TABLE `researcher_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `institution` VARCHAR(200) NOT NULL,
  `department` VARCHAR(150) DEFAULT NULL,
  `program` VARCHAR(150) DEFAULT NULL,
  `student_or_faculty_id` VARCHAR(80) DEFAULT NULL,
  `adviser_name` VARCHAR(150) DEFAULT NULL,
  `adviser_email` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_researcher_profiles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 4: password_resets
-- Hashed password reset tokens with expiry.
-- ============================================================
CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_password_resets_token` (`token_hash`),
  INDEX `idx_password_resets_user` (`user_id`),
  INDEX `idx_password_resets_expires` (`expires_at`),
  CONSTRAINT `fk_password_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 5: login_attempts
-- Brute-force throttling log by email and IP address.
-- ============================================================
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `succeeded` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_login_attempts_email_time` (`email`, `attempted_at`),
  INDEX `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 6: cottages
-- Floating cottage inventory (supports overnight & day-use).
-- ============================================================
CREATE TABLE `cottages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `location_spot` VARCHAR(120) DEFAULT 'Main Lagoon Mooring',
  `description` TEXT DEFAULT NULL,
  `capacity` INT UNSIGNED NOT NULL,
  `base_price` DECIMAL(10,2) NOT NULL COMMENT 'Overnight weekday rate',
  `weekend_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Overnight Fri-Sun rate',
  `day_use_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Day tour rate (08:00-17:00)',
  `holiday_price` DECIMAL(10,2) DEFAULT NULL,
  `status` ENUM('available','maintenance','retired') NOT NULL DEFAULT 'available',
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cottages_slug` (`slug`),
  INDEX `idx_cottages_status` (`status`),
  INDEX `idx_cottages_sort` (`sort_order`),
  CONSTRAINT `chk_cottages_capacity` CHECK (`capacity` > 0),
  CONSTRAINT `chk_cottages_price` CHECK (`base_price` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 7: cottage_images
-- Gallery images for each cottage.
-- ============================================================
CREATE TABLE `cottage_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cottage_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cottage_images_cottage` (`cottage_id`),
  CONSTRAINT `fk_cottage_images_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 8: amenities
-- Master list of cottage amenities.
-- ============================================================
CREATE TABLE `amenities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(50) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_amenities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 9: cottage_amenities
-- Pivot table: cottages <-> amenities.
-- ============================================================
CREATE TABLE `cottage_amenities` (
  `cottage_id` INT UNSIGNED NOT NULL,
  `amenity_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`cottage_id`, `amenity_id`),
  CONSTRAINT `fk_cottage_amenities_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cottage_amenities_amenity`
    FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 10: cottage_blackouts
-- Scheduled maintenance/weather closure windows per cottage.
-- ============================================================
CREATE TABLE `cottage_blackouts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cottage_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_blackouts_cottage_dates` (`cottage_id`, `start_date`, `end_date`),
  CONSTRAINT `fk_blackouts_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_blackouts_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_blackouts_dates`
    CHECK (`end_date` > `start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 11: water_activities
-- Available guided water activities and equipment rentals.
-- ============================================================
CREATE TABLE `water_activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `duration_minutes` INT UNSIGNED DEFAULT NULL,
  `max_participants` INT UNSIGNED DEFAULT NULL,
  `min_age` INT UNSIGNED DEFAULT 6,
  `requires_lifeguard` TINYINT(1) NOT NULL DEFAULT 1,
  `equipment_included` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_water_activities_slug` (`slug`),
  INDEX `idx_water_activities_active` (`is_active`),
  CONSTRAINT `chk_water_activities_price` CHECK (`price` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 12: reservations
-- Core cottage booking table with overlap prevention & holds.
-- ============================================================
CREATE TABLE `reservations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `cottage_id` INT UNSIGNED NOT NULL,
  `booking_type` ENUM('overnight','day_use') NOT NULL DEFAULT 'overnight',
  `check_in` DATE NOT NULL,
  `check_out` DATE NOT NULL,
  `guests_count` INT UNSIGNED NOT NULL,
  `cottage_subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `activities_subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `down_payment_required` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `down_payment` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Verified amount paid so far (compatibility alias)',
  `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of verified payments',
  `balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'total_amount - verified amount_paid',
  `payment_status` ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `status` ENUM('pending','confirmed','checked_in','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
  `hold_expires_at` DATETIME DEFAULT NULL,
  `special_requests` TEXT DEFAULT NULL,
  `confirmed_by` INT UNSIGNED DEFAULT NULL,
  `confirmed_at` DATETIME DEFAULT NULL,
  `checked_in_at` DATETIME DEFAULT NULL,
  `checked_out_at` DATETIME DEFAULT NULL,
  `cancelled_at` DATETIME DEFAULT NULL,
  `cancellation_reason` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_reservations_reference` (`reference_code`),
  INDEX `idx_reservations_user` (`user_id`),
  INDEX `idx_reservations_cottage` (`cottage_id`),
  INDEX `idx_reservations_status` (`status`),
  INDEX `idx_reservations_checkin` (`check_in`),
  INDEX `idx_reservations_checkout` (`check_out`),
  INDEX `idx_reservations_dates` (`cottage_id`, `check_in`, `check_out`, `status`),
  INDEX `idx_reservations_hold` (`status`, `hold_expires_at`),
  CONSTRAINT `fk_reservations_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_confirmed_by`
    FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_reservations_dates`
    CHECK (`check_out` > `check_in`),
  CONSTRAINT `chk_reservations_guests`
    CHECK (`guests_count` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 13: reservation_activities
-- Add-on water activities per cottage reservation.
-- ============================================================
CREATE TABLE `reservation_activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED NOT NULL,
  `activity_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `scheduled_date` DATE DEFAULT NULL,
  `scheduled_time` TIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_res_activities_reservation` (`reservation_id`),
  INDEX `idx_res_activities_activity` (`activity_id`),
  CONSTRAINT `fk_res_activities_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_res_activities_activity`
    FOREIGN KEY (`activity_id`) REFERENCES `water_activities` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_res_activities_qty`
    CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 14: reservation_status_history
-- Audit trail of every reservation status transition.
-- ============================================================
CREATE TABLE `reservation_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED NOT NULL,
  `from_status` VARCHAR(30) DEFAULT NULL,
  `to_status` VARCHAR(30) NOT NULL,
  `changed_by` INT UNSIGNED DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_res_history_reservation` (`reservation_id`),
  CONSTRAINT `fk_res_history_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_res_history_user`
    FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 15: training_programs
-- Lifeguard training program catalog.
-- ============================================================
CREATE TABLE `training_programs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `duration_weeks` INT UNSIGNED NOT NULL,
  `max_capacity` INT UNSIGNED NOT NULL COMMENT 'Default batch capacity',
  `fee` DECIMAL(10,2) NOT NULL,
  `requirements` TEXT DEFAULT NULL,
  `certification_type` VARCHAR(100) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_training_programs_slug` (`slug`),
  INDEX `idx_training_programs_active` (`is_active`),
  CONSTRAINT `chk_training_programs_cap` CHECK (`max_capacity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 16: training_schedules
-- Scheduled batch instances of training programs.
-- ============================================================
CREATE TABLE `training_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `batch_code` VARCHAR(30) NOT NULL,
  `program_id` INT UNSIGNED NOT NULL,
  `instructor_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `schedule_time` VARCHAR(100) DEFAULT NULL,
  `location` VARCHAR(200) DEFAULT NULL,
  `capacity` INT UNSIGNED DEFAULT NULL COMMENT 'Overrides program max_capacity if set',
  `enrolled_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Synced cache; live count queried in transactions',
  `status` ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_training_schedules_batch` (`batch_code`),
  INDEX `idx_training_schedules_program` (`program_id`),
  INDEX `idx_training_schedules_instructor` (`instructor_id`),
  INDEX `idx_training_schedules_status` (`status`),
  INDEX `idx_training_schedules_dates` (`start_date`, `end_date`),
  CONSTRAINT `fk_training_schedules_program`
    FOREIGN KEY (`program_id`) REFERENCES `training_programs` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_training_schedules_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_training_schedules_dates`
    CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 17: trainee_enrollments
-- Trainee enrollment records per schedule batch.
-- ============================================================
CREATE TABLE `trainee_enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `schedule_id` INT UNSIGNED NOT NULL,
  `enrollment_date` DATE NOT NULL,
  `status` ENUM('pending','approved','active','completed','dropped','rejected') NOT NULL DEFAULT 'pending',
  `payment_status` ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `progress_notes` TEXT DEFAULT NULL,
  `final_grade` DECIMAL(5,2) DEFAULT NULL,
  `certificate_issued` TINYINT(1) NOT NULL DEFAULT 0,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `rejection_reason` TEXT DEFAULT NULL,
  `completed_at` DATE DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_enrollments_reference` (`reference_code`),
  UNIQUE KEY `uk_enrollment_user_schedule` (`user_id`, `schedule_id`),
  INDEX `idx_enrollments_user` (`user_id`),
  INDEX `idx_enrollments_schedule` (`schedule_id`),
  INDEX `idx_enrollments_status` (`status`),
  CONSTRAINT `fk_enrollments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_schedule`
    FOREIGN KEY (`schedule_id`) REFERENCES `training_schedules` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_approved_by`
    FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 18: enrollment_assessments
-- Practical & theoretical skill assessments recorded by staff.
-- ============================================================
CREATE TABLE `enrollment_assessments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enrollment_id` INT UNSIGNED NOT NULL,
  `skill_area` VARCHAR(150) NOT NULL,
  `score` DECIMAL(5,2) NOT NULL,
  `max_score` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `passed` TINYINT(1) NOT NULL DEFAULT 1,
  `remarks` TEXT DEFAULT NULL,
  `assessed_by` INT UNSIGNED NOT NULL,
  `assessed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_assessments_enrollment` (`enrollment_id`),
  CONSTRAINT `fk_assessments_enrollment`
    FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assessments_instructor`
    FOREIGN KEY (`assessed_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 19: certificates
-- Official lifeguard completion certificates (1:1 enrollment).
-- ============================================================
CREATE TABLE `certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enrollment_id` INT UNSIGNED NOT NULL,
  `certificate_number` VARCHAR(40) NOT NULL,
  `issued_by` INT UNSIGNED NOT NULL,
  `issued_at` DATE NOT NULL,
  `valid_until` DATE DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_certificates_enrollment` (`enrollment_id`),
  UNIQUE KEY `uk_certificates_number` (`certificate_number`),
  CONSTRAINT `fk_certificates_enrollment`
    FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_certificates_issued_by`
    FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 20: research_reservations
-- Academic thesis, marine field study & survey bookings.
-- ============================================================
CREATE TABLE `research_reservations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `cottage_id` INT UNSIGNED DEFAULT NULL COMMENT 'Optional floating platform base',
  `title` VARCHAR(300) NOT NULL,
  `institution` VARCHAR(200) DEFAULT NULL,
  `adviser_name` VARCHAR(150) DEFAULT NULL,
  `adviser_email` VARCHAR(255) DEFAULT NULL,
  `research_type` ENUM('thesis','dissertation','field_study','survey','other') NOT NULL,
  `description` TEXT DEFAULT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `participants_count` INT UNSIGNED DEFAULT 1,
  `equipment_needed` TEXT DEFAULT NULL,
  `fee` DECIMAL(10,2) NOT NULL DEFAULT 1500.00,
  `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('unpaid','partial','paid','waived') NOT NULL DEFAULT 'unpaid',
  `status` ENUM('pending','approved','ongoing','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `admin_notes` TEXT DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_research_reference` (`reference_code`),
  INDEX `idx_research_user` (`user_id`),
  INDEX `idx_research_cottage` (`cottage_id`),
  INDEX `idx_research_status` (`status`),
  INDEX `idx_research_dates` (`start_date`, `end_date`),
  CONSTRAINT `fk_research_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_research_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_research_approved_by`
    FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_research_dates`
    CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 21: research_documents
-- Uploaded proposals, endorsement letters & permits.
-- ============================================================
CREATE TABLE `research_documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `research_id` INT UNSIGNED NOT NULL,
  `doc_type` ENUM('proposal','endorsement_letter','ethics_clearance','school_id','final_output','other') NOT NULL DEFAULT 'proposal',
  `title` VARCHAR(200) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_research_docs_research` (`research_id`),
  CONSTRAINT `fk_research_docs_research`
    FOREIGN KEY (`research_id`) REFERENCES `research_reservations` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_research_docs_user`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 22: payments
-- Unified payment ledger for reservations, enrollments & research.
-- ============================================================
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` INT UNSIGNED DEFAULT NULL,
  `enrollment_id` INT UNSIGNED DEFAULT NULL,
  `research_id` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_type` ENUM('down_payment','full_payment','balance','refund') NOT NULL,
  `payment_method` ENUM('cash','gcash','maya','bank_transfer','demo') NOT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `reference_number` VARCHAR(100) DEFAULT NULL,
  `proof_image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','verified','rejected','refunded') NOT NULL DEFAULT 'pending',
  `verified_by` INT UNSIGNED DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `rejection_reason` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_payments_reservation` (`reservation_id`),
  INDEX `idx_payments_enrollment` (`enrollment_id`),
  INDEX `idx_payments_research` (`research_id`),
  INDEX `idx_payments_user` (`user_id`),
  INDEX `idx_payments_status` (`status`, `is_demo`),
  CONSTRAINT `fk_payments_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_enrollment`
    FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_research`
    FOREIGN KEY (`research_id`) REFERENCES `research_reservations` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_verified_by`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_payments_amount`
    CHECK (`amount` > 0),
  CONSTRAINT `chk_payments_single_target`
    CHECK (
      (`reservation_id` IS NOT NULL) +
      (`enrollment_id` IS NOT NULL) +
      (`research_id` IS NOT NULL) = 1
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 23: message_threads
-- Conversation threads between clients and resort staff/admin.
-- ============================================================
CREATE TABLE `message_threads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject` VARCHAR(255) NOT NULL,
  `category` ENUM('reservation','training','research','payment','general') NOT NULL DEFAULT 'general',
  `client_user_id` INT UNSIGNED NOT NULL,
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `reservation_id` INT UNSIGNED DEFAULT NULL,
  `enrollment_id` INT UNSIGNED DEFAULT NULL,
  `research_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('open','resolved','closed') NOT NULL DEFAULT 'open',
  `client_last_read_at` DATETIME DEFAULT NULL,
  `staff_last_read_at` DATETIME DEFAULT NULL,
  `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_threads_client` (`client_user_id`),
  INDEX `idx_threads_assigned` (`assigned_to`),
  INDEX `idx_threads_status_last` (`status`, `last_message_at`),
  CONSTRAINT `fk_threads_client`
    FOREIGN KEY (`client_user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_assigned`
    FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_enrollment`
    FOREIGN KEY (`enrollment_id`) REFERENCES `trainee_enrollments` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_threads_research`
    FOREIGN KEY (`research_id`) REFERENCES `research_reservations` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 24: messages
-- Individual messages within a thread (retains legacy columns
-- receiver_id, subject, parent_id, is_read for compatibility).
-- ============================================================
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `thread_id` INT UNSIGNED DEFAULT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(255) NOT NULL DEFAULT '',
  `body` TEXT NOT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_messages_thread` (`thread_id`, `created_at`),
  INDEX `idx_messages_sender` (`sender_id`),
  INDEX `idx_messages_receiver` (`receiver_id`),
  INDEX `idx_messages_parent` (`parent_id`),
  INDEX `idx_messages_read` (`receiver_id`, `is_read`),
  CONSTRAINT `fk_messages_thread`
    FOREIGN KEY (`thread_id`) REFERENCES `message_threads` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_receiver`
    FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `messages` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 25: notifications
-- System notifications for all users.
-- ============================================================
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` ENUM('reservation','payment','training','research','message','system') NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_notifications_user` (`user_id`),
  INDEX `idx_notifications_read` (`user_id`, `is_read`),
  INDEX `idx_notifications_type` (`type`),
  CONSTRAINT `fk_notifications_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 26: system_settings
-- Application configuration key-value store.
-- ============================================================
CREATE TABLE `system_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`),
  INDEX `idx_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE 27: activity_logs
-- Audit trail for admin, staff, and security actions.
-- ============================================================
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `table_name` VARCHAR(100) DEFAULT NULL,
  `record_id` INT UNSIGNED DEFAULT NULL,
  `old_values` JSON DEFAULT NULL,
  `new_values` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_activity_logs_user` (`user_id`),
  INDEX `idx_activity_logs_action` (`action`),
  INDEX `idx_activity_logs_table` (`table_name`),
  INDEX `idx_activity_logs_created` (`created_at`),
  CONSTRAINT `fk_activity_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DEFAULT SYSTEM SETTINGS
-- ============================================================
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'WaveReserve', 'general'),
('site_tagline', 'Floating Cottage Reservation, Lifeguard Schooling & Research Management', 'general'),
('site_email', 'reservations@wavereserve.ph', 'general'),
('site_phone', '+63 917 842 6190', 'general'),
('site_address', 'Kuya Jessie''s Floating Houses, Brgy. San Vicente Coastal Lagoon, Philippines', 'general'),
('down_payment_percent', '50', 'payment'),
('payment_mode', 'demo', 'payment'),
('gcash_account_name', 'Jessie M. Dela Cruz', 'payment'),
('gcash_account_number', '0917-842-6190', 'payment'),
('bank_name', 'BDO Unibank', 'payment'),
('bank_account_name', 'Kuya Jessie Floating Houses Resort', 'payment'),
('bank_account_number', '0042-8190-5521', 'payment'),
('currency', 'PHP', 'payment'),
('currency_symbol', '₱', 'payment'),
('max_booking_advance_days', '90', 'reservation'),
('min_booking_advance_hours', '24', 'reservation'),
('hold_expiry_hours', '24', 'reservation'),
('cancellation_hours', '48', 'reservation'),
('check_in_time', '14:00', 'reservation'),
('check_out_time', '12:00', 'reservation'),
('day_use_start_time', '08:00', 'reservation'),
('day_use_end_time', '17:00', 'reservation'),
('default_research_fee', '1500.00', 'research'),
('maintenance_mode', '0', 'system'),
('registration_enabled', '1', 'system');

-- ============================================================
-- DEFAULT USERS (ALL 5 ROLES)
-- Passwords:
--   admin@konekta.test      -> Admin123!
--   staff@konekta.test      -> Staff123!
--   client1@konekta.test    -> Client123!
--   client2@konekta.test    -> Client456!
--   trainee1@konekta.test   -> Trainee123!
--   trainee2@konekta.test   -> Trainee456!
--   researcher1@konekta.test-> Research123!
--   researcher2@konekta.test-> Research456!
-- ============================================================
INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `phone`, `password_hash`, `role`, `address`, `is_active`, `email_verified_at`) VALUES
(1, 'Jessie', 'Dela Cruz', 'admin@konekta.test', '09178426190', '$2y$10$oyehSspctBm07l1mr9Pd7eVWxVreJqv216bFEKgjR.IeHRU5cExW.', 'admin', 'Brgy. San Vicente Coastal Lagoon', 1, NOW()),
(2, 'Marco', 'Villanueva', 'staff@konekta.test', '09175501122', '$2y$10$F84bPOzMAf1zMCHZnuGoXu7VUEwqJDgk.3hFJvfmSLd1gXaeT5j4.', 'staff', 'Poblacion, Coastal District', 1, NOW()),
(3, 'Clarisse', 'Mendoza', 'client1@konekta.test', '09183349012', '$2y$10$Yj9DmTJin1n0g2rOkyrjE.3WrQD53wr/Zdnht7US1bmbh/nf6BgR.', 'guest', 'Makati City, Metro Manila', 1, NOW()),
(4, 'Rafael', 'Soriano', 'client2@konekta.test', '09192284410', '$2y$10$LTiygW.esH4g/6cUOTyL0eIQbvW1KFyrg/4AI2SqGMvnTCtIDjOgS', 'guest', 'Cebu City, Cebu', 1, NOW()),
(5, 'Carlo', 'Bautista', 'trainee1@konekta.test', '09204451988', '$2y$10$qfqC/4jyRdqEKEduQIRAbuCbkl8JaIIcFjdlmkRdcmICVkt3.3G3O', 'trainee', 'Tagbilaran City, Bohol', 1, NOW()),
(6, 'Hannah', 'Reyes', 'trainee2@konekta.test', '09218837465', '$2y$10$LwNcBMIAIbXMiBLcCma6Qu.bbKy6EGQQxfOG.19lo2WMPF7UfkYtu', 'trainee', 'Dumaguete City, Negros Oriental', 1, NOW()),
(7, 'Dr. Elena', 'Pascual', 'researcher1@konekta.test', '09176632019', '$2y$10$sfo4.65Gwig8IbUgOnHL6OZpKc.w3OmLfL/PN86s6.iFL.8kJv/nW', 'researcher', 'UP Marine Science Institute, Quezon City', 1, NOW()),
(8, 'Miguel', 'Alcaraz', 'researcher2@konekta.test', '09187712309', '$2y$10$iUOhnRsm8F23VE9EuGdwqeD2HYQ1P3NMxlH2AOxWsuQsD7UGespxW', 'researcher', 'Silliman University Institute of Environmental & Marine Sciences', 1, NOW());

-- ============================================================
-- DEFAULT AMENITIES ("What's Inside" & "Freebies")
-- ============================================================
INSERT INTO `amenities` (`id`, `name`, `icon`) VALUES
(1, 'Kitchen with Gasul & Utensils', 'bi-fire'),
(2, '12 Beds with Bedsheets, Pillow & Blanket', 'bi-moon-stars'),
(3, 'Tables and Chairs', 'bi-columns-gap'),
(4, 'Hammock / Duyan', 'bi-wind'),
(5, 'Grills / Ihawan', 'bi-fire'),
(6, 'Toilet for wewe ONLY', 'bi-door-open'),
(7, 'Flooring - WPC', 'bi-grid-3x3'),
(8, 'SOLAR with Lights & Phone Charging', 'bi-lightning-charge'),
(9, '2 Unit of Kayaks (Double/Single)', 'bi-water'),
(10, 'Lifevest (In any sizes)', 'bi-life-preserver'),
(11, 'Shuttleboat as your Service anytime', 'bi-tsunami'),
(12, 'Use of Toilets & Shower rooms', 'bi-droplet'),
(13, 'Use of Ice Box', 'bi-snow'),
(14, '2 Lifeguards', 'bi-shield-check'),
(15, '2 Boatman', 'bi-person-badge'),
(16, '4 Tour Destinations Included', 'bi-compass');

-- ============================================================
-- DEFAULT FLOATING COTTAGES (KUYA JESSIE'S FLEET)
-- ============================================================
INSERT INTO `cottages` (`id`, `name`, `slug`, `location_spot`, `description`, `capacity`, `base_price`, `weekend_price`, `day_use_price`, `holiday_price`, `status`, `featured_image`, `sort_order`) VALUES
(1, 'Balyena', 'balyena', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/balyena.jpg', 1),
(2, 'Bluestar', 'bluestar', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/bluestar.jpg', 2),
(3, 'Pawikan', 'pawikan', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/pawikan.jpg', 3),
(4, 'Tampal Puke', 'tampal-puke', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/tampal-puke.jpg', 4),
(5, 'Kulapo', 'kulapo', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/kulapo.jpg', 5),
(6, 'Dalagang Bukid', 'dalagang-bukid', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/dalagang-bukid.jpg', 6);

INSERT INTO `cottage_amenities` (`cottage_id`, `amenity_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11), (1, 12), (1, 13), (1, 14), (1, 15), (1, 16),
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7), (2, 8), (2, 9), (2, 10), (2, 11), (2, 12), (2, 13), (2, 14), (2, 15), (2, 16),
(3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 6), (3, 7), (3, 8), (3, 9), (3, 10), (3, 11), (3, 12), (3, 13), (3, 14), (3, 15), (3, 16),
(4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 6), (4, 7), (4, 8), (4, 9), (4, 10), (4, 11), (4, 12), (4, 13), (4, 14), (4, 15), (4, 16),
(5, 1), (5, 2), (5, 3), (5, 4), (5, 5), (5, 6), (5, 7), (5, 8), (5, 9), (5, 10), (5, 11), (5, 12), (5, 13), (5, 14), (5, 15), (5, 16),
(6, 1), (6, 2), (6, 3), (6, 4), (6, 5), (6, 6), (6, 7), (6, 8), (6, 9), (6, 10), (6, 11), (6, 12), (6, 13), (6, 14), (6, 15), (6, 16);

-- ============================================================
-- DEFAULT WATER ACTIVITIES
-- ============================================================
INSERT INTO `water_activities` (`id`, `name`, `slug`, `description`, `price`, `duration_minutes`, `max_participants`, `min_age`, `requires_lifeguard`, `equipment_included`, `image`, `is_active`) VALUES
(1, 'Mangrove & Lagoon Kayak Trail', 'mangrove-lagoon-kayak-trail', 'Guided paddle through calm mangrove channels and shallow patch reefs with a certified water safety guide.', 750.00, 90, 8, 8, 1, 'Tandem or solo sea kayak, carbon paddle, coast guard PFD, dry bag', 'activities/kayak-trail.svg', 1),
(2, 'Coral Sanctuary Guided Snorkeling', 'coral-sanctuary-guided-snorkeling', 'Explore the Giant Clam and Coral Garden sanctuary with a resident marine guide and surface rescue float.', 950.00, 90, 10, 7, 1, 'Tempered glass mask, purge snorkel, open-heel fins, rescue tow float', 'activities/reef-snorkel.svg', 1),
(3, 'Traditional Outrigger Sunset Sail', 'traditional-outrigger-sunset-sail', 'Late-afternoon sail aboard a rigged paraw outrigger across the outer bay with fresh buko refreshments.', 1400.00, 75, 6, 6, 1, 'Life vest, waterproof poncho, chilled coconut water', 'activities/sunset-sail.svg', 1),
(4, 'Stand-Up Paddleboard (SUP) Session', 'stand-up-paddleboard-session', 'Morning or golden-hour flatwater paddleboarding around the floating house anchorage.', 600.00, 60, 6, 10, 1, '10''6" all-round SUP board, ankle leash, adjustable paddle, PFD', 'activities/sup-session.svg', 1),
(5, 'Introductory Freediving & Breath-Hold Clinic', 'intro-freediving-clinic', 'Line-assisted equalization and breath-hold fundamentals conducted off Balsa Sinag at the 8-meter drop-off.', 1850.00, 120, 6, 14, 1, 'Low-volume mask, bi-fins, weight belt, lanyard, surface buoy & line', 'activities/freedive-clinic.svg', 1),
(6, 'Banana Boat Rental', 'banana-boat-rental', 'Thrilling high-speed banana boat ride towed across the calm, open waters of the Calatagan lagoon.', 2500.00, 15, 8, 7, 1, 'Inflatable banana boat, tow line, Coast Guard certified PFD life vests, licensed boatman & spotter', 'activities/banana-boat.svg', 1),
(7, 'Snorkeling Adventure', 'snorkeling-adventure', 'Guided snorkeling exploration of the vibrant coral reefs, giant clams, starfish shallows, and coral nursery.', 3500.00, 90, 10, 6, 1, 'Tempered glass mask, purge snorkel, open-heel fins, surface rescue float, boat transfer', 'activities/snorkeling-adventure.svg', 1),
(8, 'Kayaking Rental', 'kayaking-rental', 'Solo or tandem ocean kayak rental for exploring sandbars and lagoon shallows (2 units already included free with cottage stay).', 600.00, 60, 2, 6, 1, 'Single or tandem sea kayak, lightweight paddles, Coast Guard certified life vests', 'activities/kayak-rental.svg', 1),
(9, 'Jetski Rental', 'jetski-rental', 'High-powered jet ski rental with comprehensive safety briefing across designated open-bay riding circuits.', 4500.00, 30, 2, 12, 1, 'Yamaha/Sea-Doo watercraft, safety tether lanyard, fitted life vest, certified safety briefing', 'activities/jetski-rental.svg', 1),
(10, 'Sunset Viewing', 'sunset-viewing', 'Complimentary golden-hour sunset experience with panoramic views over the Calatagan horizon and coral lagoon.', 0.00, 60, 20, 0, 0, 'Sunset veranda access, hammock deck, cushioned lounge seating (Free & complimentary for all guests)', 'activities/sunset-viewing.svg', 1),
(11, 'Birdwatching', 'birdwatching', 'Complimentary guided birdwatching across 75 hectares of protected mangrove wetlands and shallow sandbar resting grounds.', 0.00, 60, 15, 5, 1, 'Migratory bird checklist, binoculars assistance, local eco-guide (Free & complimentary for all guests)', 'activities/birdwatching.svg', 1),
(12, 'Mangrove Tour', 'mangrove-tour', 'Complimentary guided boat excursion through the 75-hectare Labunusan Mangrove Forest Park conservation channels.', 0.00, 45, 20, 0, 1, 'Shuttleboat transfer, safety life vests, conservation guide (Free & included with cottage stay)', 'activities/mangrove-tour.svg', 1),
(13, 'Seagrass Tour', 'seagrass-tour', 'Complimentary shallow-water walking and exploration tour discovering thriving seagrass beds, starfish, and marine nurseries.', 0.00, 45, 20, 4, 1, 'Guided shallow-water path, safety life vests, volunteer marine guide (Free & included with cottage stay)', 'activities/seagrass-tour.svg', 1);

-- ============================================================
-- DEFAULT LIFEGUARD TRAINING PROGRAMS & SCHEDULES
-- ============================================================
INSERT INTO `training_programs` (`id`, `title`, `slug`, `description`, `duration_weeks`, `max_capacity`, `fee`, `requirements`, `certification_type`, `image`, `is_active`) VALUES
(1, 'Open Water & Lagoon Rescue Lifeguard Course', 'open-water-lagoon-rescue-lifeguard', 'Comprehensive coastal and lagoon lifeguarding curriculum covering 400m timed swim, torpedo buoy & rescue board recoveries, spinal management in shallow water, CPR/AED, and oxygen administration.', 6, 12, 12500.00, 'Minimum age 18; able to swim 300m continuously (freestyle/breaststroke); medical clearance certificate.', 'Certified Open Water Lifeguard (Level II)', 'training/open-water-rescue.svg', 1),
(2, 'Junior Water Safety & Lifesaving Bootcamp', 'junior-water-safety-lifesaving-bootcamp', 'Structured water confidence, survival floating, reach-and-throw rescues, and basic first aid tailored for youth and student swimmers.', 4, 15, 7800.00, 'Ages 12–17; signed parental consent form; basic 50m swim capability.', 'Junior Lifesaver Bronze Medallion', 'training/junior-lifesaver.svg', 1),
(3, 'Resort & Floating Facility Emergency Responder', 'resort-floating-facility-responder', 'Intensive practical program for hospitality crew, boatmen, and eco-guides focusing on boat-to-water extraction, guest panic control, weather evacuation, and basic life support.', 3, 10, 9200.00, 'Minimum age 18; able to tread water for 5 minutes and swim 100m.', 'Coastal Hospitality Safety & BLS Certificate', 'training/resort-responder.svg', 1);

INSERT INTO `training_schedules` (`id`, `batch_code`, `program_id`, `instructor_id`, `start_date`, `end_date`, `schedule_time`, `location`, `capacity`, `enrolled_count`, `status`) VALUES
(1, 'OWL-2026-B1', 1, 2, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 52 DAY), 'Mon / Wed / Fri · 07:00 AM – 11:30 AM', 'Balsa Sinag Training Platform & East Channel', 12, 2, 'upcoming'),
(2, 'JWS-2026-B1', 2, 2, DATE_ADD(CURDATE(), INTERVAL 18 DAY), DATE_ADD(CURDATE(), INTERVAL 46 DAY), 'Sat / Sun · 08:00 AM – 12:00 PM', 'Shallow Lagoon Sanctuary Zone', 15, 1, 'upcoming'),
(3, 'RFR-2026-B0', 3, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Tue / Thu / Sat · 08:00 AM – 12:00 PM', 'Main Dock & Balsa Habagat', 10, 1, 'completed');

COMMIT;
