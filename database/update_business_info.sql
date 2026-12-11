-- ============================================================
-- KUYA JESSIE'S FLOATING HOUSES — Real Business Info Migration
-- ============================================================
-- Updates system_settings with official business details,
-- adds Maya remittance and minimum reservation fee keys,
-- and creates educational_inquiries table for Floating Classroom.
-- ============================================================

USE `konekta_balsa_db`;

-- 1. Educational Inquiries Table
CREATE TABLE IF NOT EXISTS `educational_inquiries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reference_code` VARCHAR(32) NOT NULL UNIQUE,
  `school_name` VARCHAR(255) NOT NULL,
  `contact_person` VARCHAR(150) NOT NULL,
  `contact_number` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `participants_count` INT UNSIGNED NOT NULL,
  `preferred_date` DATE NOT NULL,
  `program_name` VARCHAR(150) NOT NULL,
  `purpose_of_visit` TEXT NOT NULL,
  `additional_requirements` TEXT DEFAULT NULL,
  `status` ENUM('new', 'in_review', 'responded', 'confirmed', 'declined') NOT NULL DEFAULT 'new',
  `admin_notes` TEXT DEFAULT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_edu_status` (`status`),
  INDEX `idx_edu_preferred_date` (`preferred_date`),
  CONSTRAINT `fk_educational_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Update Official Business Information in system_settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
  ('site_name', 'Kuya Jessie\'s Floating Houses', 'general'),
  ('site_tagline', 'Floating Cottages & Floating Classroom Science Program in Calatagan, Batangas', 'general'),
  ('site_address', 'Sitio Bulihan, Brgy. Gulod, Calatagan, Batangas 4215, Philippines', 'general'),
  ('site_phone', '0949 323 3940', 'general'),
  ('site_phone_secondary', '0956 886 3232', 'general'),
  ('site_email', 'reservations@kuyajessiefloatinghouses.ph', 'general'),
  ('google_maps_url', 'https://maps.app.goo.gl/chSz7puER567gU2k7', 'general'),
  ('min_reservation_fee', '2000.00', 'payment'),
  ('down_payment_percent', '50', 'payment'),
  ('gcash_account_name', 'JESIDERIO D', 'payment'),
  ('gcash_account_number', '0949 323 3940', 'payment'),
  ('maya_account_name', 'Jesiderio Fronda Delos Reyes', 'payment'),
  ('maya_account_number', '0949 323 3940', 'payment'),
  ('bank_name', 'BDO Bank', 'payment'),
  ('bank_account_name', 'JESIDERIO FRONDA DELOS REYES', 'payment'),
  ('bank_account_number', '011820038414', 'payment'),
  ('day_use_start_time', '07:00', 'reservation'),
  ('day_use_end_time', '17:00', 'reservation'),
  ('check_in_time', '14:00', 'reservation'),
  ('check_out_time', '12:00', 'reservation')
ON DUPLICATE KEY UPDATE
  `setting_value` = VALUES(`setting_value`),
  `setting_group` = VALUES(`setting_group`);

-- 2b. Official Kuya Jessie Floating Houses Fleet & Inclusions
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
(16, '4 Tour Destinations Included', 'bi-compass')
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `icon` = VALUES(`icon`);

INSERT INTO `cottages` (`id`, `name`, `slug`, `location_spot`, `description`, `capacity`, `base_price`, `weekend_price`, `day_use_price`, `holiday_price`, `status`, `featured_image`, `sort_order`) VALUES
(1, 'Balyena', 'balyena', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/balyena.jpg', 1),
(2, 'Bluestar', 'bluestar', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/bluestar.jpg', 2),
(3, 'Pawikan', 'pawikan', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/pawikan.jpg', 3),
(4, 'Tampal Puke', 'tampal-puke', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/tampal-puke.jpg', 4),
(5, 'Kulapo', 'kulapo', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/kulapo.jpg', 5),
(6, 'Dalagang Bukid', 'dalagang-bukid', 'Labunusan Sandbar — Docking Area', 'DAYTOUR (7am–5pm): 10 pax below ₱8,500 | 12–15 pax ₱10,000 | 16–20 pax ₱12,500. OVERNIGHT (2pm–12pm): 10 pax below ₱12,000 | 12–15 pax ₱15,000 | 16–20 pax ₱20,000. Inside: Kitchen w/ Gasul & Utensils, 12 Beds w/ Bedsheets/Pillow/Blanket, Tables & Chairs, Hammock/Duyan, Grills/Ihawan, Toilet (wewe only), WPC Flooring, Solar Lights & Charging. Freebies: 2 Kayaks, Lifevests, Shuttleboat anytime, Toilets & Shower rooms, Ice Box, 2 Lifeguards, 2 Boatman, 4 Tour Destinations (Labunusan Sandbar, Labunusan Mangrove Forest, Conservation Park, Coral Reef Snorkeling, StarFish Island, Magnanay Sandbar).', 20, 12000.00, 15000.00, 8500.00, 20000.00, 'available', 'cottages/dalagang-bukid.jpg', 6)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `slug` = VALUES(`slug`),
  `location_spot` = VALUES(`location_spot`),
  `description` = VALUES(`description`),
  `capacity` = VALUES(`capacity`),
  `base_price` = VALUES(`base_price`),
  `weekend_price` = VALUES(`weekend_price`),
  `day_use_price` = VALUES(`day_use_price`),
  `holiday_price` = VALUES(`holiday_price`),
  `featured_image` = VALUES(`featured_image`),
  `sort_order` = VALUES(`sort_order`);

DELETE FROM `cottage_amenities` WHERE `cottage_id` IN (1, 2, 3, 4, 5, 6);
INSERT INTO `cottage_amenities` (`cottage_id`, `amenity_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11), (1, 12), (1, 13), (1, 14), (1, 15), (1, 16),
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7), (2, 8), (2, 9), (2, 10), (2, 11), (2, 12), (2, 13), (2, 14), (2, 15), (2, 16),
(3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 6), (3, 7), (3, 8), (3, 9), (3, 10), (3, 11), (3, 12), (3, 13), (3, 14), (3, 15), (3, 16),
(4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 6), (4, 7), (4, 8), (4, 9), (4, 10), (4, 11), (4, 12), (4, 13), (4, 14), (4, 15), (4, 16),
(5, 1), (5, 2), (5, 3), (5, 4), (5, 5), (5, 6), (5, 7), (5, 8), (5, 9), (5, 10), (5, 11), (5, 12), (5, 13), (5, 14), (5, 15), (5, 16),
(6, 1), (6, 2), (6, 3), (6, 4), (6, 5), (6, 6), (6, 7), (6, 8), (6, 9), (6, 10), (6, 11), (6, 12), (6, 13), (6, 14), (6, 15), (6, 16);

INSERT INTO `cottage_images` (`id`, `cottage_id`, `image_path`, `caption`, `sort_order`) VALUES
(1, 1, 'cottages/balyena.jpg', 'Balyena Floating House at Labunusan Sandbar', 1),
(2, 2, 'cottages/bluestar.jpg', 'Bluestar Floating House with kayaks and upper deck', 1),
(3, 3, 'cottages/pawikan.jpg', 'Pawikan Floating House two-story veranda at golden hour', 1),
(4, 4, 'cottages/tampal-puke.jpg', 'Tampal Puke Floating House moored in shallow crystal water', 1),
(5, 5, 'cottages/kulapo.jpg', 'Kulapo Floating House with view deck tower', 1),
(6, 6, 'cottages/dalagang-bukid.jpg', 'Dalagang Bukid Floating House with upper lounge deck', 1)
ON DUPLICATE KEY UPDATE
  `image_path` = VALUES(`image_path`),
  `caption` = VALUES(`caption`);

-- 3. Add inquiry_id to message_threads if not present
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'konekta_balsa_db' AND TABLE_NAME = 'message_threads' AND COLUMN_NAME = 'inquiry_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `message_threads` ADD COLUMN `inquiry_id` INT UNSIGNED DEFAULT NULL AFTER `research_id`, ADD CONSTRAINT `fk_threads_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `educational_inquiries`(`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;


