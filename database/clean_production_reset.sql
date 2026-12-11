-- ============================================================
-- WAVERESERVE — Clean Production Reset (Remove All Demo / Seed Data)
-- ============================================================
-- Run this in InfinityFree phpMyAdmin (SQL tab) or local XAMPP
-- phpMyAdmin to remove ALL seeded/demo users, bookings, payments,
-- enrollments, reviews, messages, logs, research & inquiries.
--
-- KEEPS all real Kuya Jessie business data:
--   • 6 Floating Cottages, Amenities & Photos
--   • Guided Water Activities
--   • Lifeguard Training Programs, Batches & Session Timetables
--   • Official System Settings (GCash, Maya, BDO, Rates, Contact)
--   • Official Admin (iancabral977@gmail.com) & Staff (jedrickvillanueva363@gmail.com)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1) Clear all demo/seeded transactions, reviews, messages, logs & retired modules
TRUNCATE TABLE `activity_logs`;
TRUNCATE TABLE `certificates`;
TRUNCATE TABLE `cottage_blackouts`;
TRUNCATE TABLE `educational_inquiries`;
TRUNCATE TABLE `enrollment_assessments`;
TRUNCATE TABLE `guest_reviews`;
TRUNCATE TABLE `login_attempts`;
TRUNCATE TABLE `messages`;
TRUNCATE TABLE `message_threads`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `password_resets`;
TRUNCATE TABLE `payments`;
TRUNCATE TABLE `research_documents`;
TRUNCATE TABLE `research_reservations`;
TRUNCATE TABLE `researcher_profiles`;
TRUNCATE TABLE `reservation_activities`;
TRUNCATE TABLE `reservation_status_history`;
TRUNCATE TABLE `reservations`;
TRUNCATE TABLE `trainee_enrollments`;
TRUNCATE TABLE `trainee_profiles`;

-- 2) Reset Lifeguard Training batch enrolled counters to 0
UPDATE `training_schedules` SET `enrolled_count` = 0;

-- 3) Remove all seeded/demo users except Admin (id = 1) and Staff (id = 2)
DELETE FROM `users` WHERE `id` NOT IN (1, 2);

-- 4) Set official Admin (id = 1) and Staff (id = 2) accounts
UPDATE `users`
SET `first_name`         = 'Ian',
    `last_name`          = 'Cabral',
    `email`              = 'iancabral977@gmail.com',
    `password_hash`      = '$2y$10$dpymio47wRPPI07jtzZIRuhD2VjPTdiMRB4mCXHNKUR3BQDTIyPvC',
    `role`               = 'admin',
    `is_active`          = 1,
    `failed_login_count` = 0,
    `locked_until`       = NULL
WHERE `id` = 1;

UPDATE `users`
SET `first_name`         = 'Jedrick',
    `last_name`          = 'Villanueva',
    `email`              = 'jedrickvillanueva363@gmail.com',
    `password_hash`      = '$2y$10$NuDpwLunGpN6ScdUJ8noM.uOaSIqOd7NUDmCQNkoc0xAdoXGT3ANS',
    `role`               = 'staff',
    `is_active`          = 1,
    `failed_login_count` = 0,
    `locked_until`       = NULL
WHERE `id` = 2;

ALTER TABLE `users` AUTO_INCREMENT = 3;

SET FOREIGN_KEY_CHECKS = 1;

-- 5) Verification summary
SELECT `id`, `first_name`, `last_name`, `email`, `role`, `is_active` FROM `users` ORDER BY `id`;
SELECT
  (SELECT COUNT(*) FROM `cottages`) AS cottages_kept,
  (SELECT COUNT(*) FROM `water_activities`) AS activities_kept,
  (SELECT COUNT(*) FROM `training_programs`) AS programs_kept,
  (SELECT COUNT(*) FROM `reservations`) AS reservations_count,
  (SELECT COUNT(*) FROM `payments`) AS payments_count,
  (SELECT COUNT(*) FROM `guest_reviews`) AS reviews_count;
