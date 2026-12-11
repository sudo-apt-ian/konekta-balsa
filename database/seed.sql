-- ============================================================
-- WAVERESERVE — Operational Seed Data (database/seed.sql)
-- ============================================================
-- !! DEMO / STAGING DATA ONLY — DO NOT IMPORT ON PRODUCTION !!
-- It references demo @konekta.test accounts whose passwords are published
-- in database/README.md. Run database/remove_demo_accounts.sql before go-live.
--
-- Run after importing database/konekta_balsa_db.sql:
--   mysql -u root konekta_balsa_db < database/seed.sql
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

USE `konekta_balsa_db`;

-- ============================================================
-- 1. TRAINEE & RESEARCHER EXTENDED PROFILES
-- ============================================================
INSERT INTO `trainee_profiles` (`user_id`, `birthdate`, `sex`, `swimming_level`, `emergency_contact_name`, `emergency_contact_phone`, `medical_notes`) VALUES
(5, '2003-04-15', 'male', 'advanced', 'Roberto Bautista', '09173309911', 'Cleared for open-water endurance swimming; no known allergies.'),
(6, '2004-09-22', 'female', 'intermediate', 'Lorna Reyes', '09184421008', 'Cleared for full physical training.')
ON DUPLICATE KEY UPDATE
  `swimming_level` = VALUES(`swimming_level`),
  `emergency_contact_name` = VALUES(`emergency_contact_name`);

INSERT INTO `researcher_profiles` (`user_id`, `institution`, `department`, `program`, `student_or_faculty_id`, `adviser_name`, `adviser_email`) VALUES
(7, 'UP Marine Science Institute', 'Coral Reef Ecology Lab', 'PhD Marine Science', 'UPMSI-2024-081', 'Dr. Arturo Gomez', 'agomez@msi.upd.edu.ph'),
(8, 'Silliman University', 'Institute of Environmental & Marine Sciences', 'BS Marine Biology', 'SU-2023-4192', 'Dr.Elena Pascual', 'researcher1@konekta.test')
ON DUPLICATE KEY UPDATE
  `institution` = VALUES(`institution`),
  `program` = VALUES(`program`);

-- ============================================================
-- 2. COTTAGE GALLERY IMAGES & MAINTENANCE BLACKOUTS
-- ============================================================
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

INSERT INTO `cottage_blackouts` (`id`, `cottage_id`, `start_date`, `end_date`, `reason`, `created_by`) VALUES
(1, 5, DATE_ADD(CURDATE(), INTERVAL 25 DAY), DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'Scheduled bamboo pontoon re-lashing and solar battery inspection', 1)
ON DUPLICATE KEY UPDATE
  `start_date` = VALUES(`start_date`),
  `end_date` = VALUES(`end_date`),
  `reason` = VALUES(`reason`);

-- ============================================================
-- 2.1 WATER ACTIVITIES & EXCURSION ADD-ONS (ACTIVITY IN FLOATING COTTAGES)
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
(13, 'Seagrass Tour', 'seagrass-tour', 'Complimentary shallow-water walking and exploration tour discovering thriving seagrass beds, starfish, and marine nurseries.', 0.00, 45, 20, 4, 1, 'Guided shallow-water path, safety life vests, volunteer marine guide (Free & included with cottage stay)', 'activities/seagrass-tour.svg', 1)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `slug` = VALUES(`slug`),
  `description` = VALUES(`description`),
  `price` = VALUES(`price`),
  `duration_minutes` = VALUES(`duration_minutes`),
  `max_participants` = VALUES(`max_participants`),
  `min_age` = VALUES(`min_age`),
  `requires_lifeguard` = VALUES(`requires_lifeguard`),
  `equipment_included` = VALUES(`equipment_included`),
  `is_active` = VALUES(`is_active`);

-- ============================================================
-- 3. COTTAGE RESERVATIONS & ADD-ON ACTIVITIES
-- ============================================================
INSERT INTO `reservations` (
  `id`, `reference_code`, `user_id`, `cottage_id`, `booking_type`,
  `check_in`, `check_out`, `guests_count`,
  `cottage_subtotal`, `activities_subtotal`, `total_amount`,
  `down_payment_required`, `down_payment`, `amount_paid`, `balance`,
  `payment_status`, `status`, `hold_expires_at`, `special_requests`,
  `confirmed_by`, `confirmed_at`
) VALUES
(
  1, 'KB-261101-A101', 3, 1, 'overnight',
  DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 4,
  7600.00, 1700.00, 9300.00,
  4650.00, 4650.00, 4650.00, 4650.00,
  'partial', 'confirmed', NULL, 'Celebrating our anniversary; early boat transfer at 1:30 PM if available.',
  1, NOW()
),
(
  2, 'KB-261105-B204', 4, 2, 'overnight',
  DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 8,
  10400.00, 1400.00, 11800.00,
  5900.00, 0.00, 0.00, 11800.00,
  'unpaid', 'pending', DATE_ADD(NOW(), INTERVAL 24 HOUR), 'Bringing two seniors; please prepare extra life vests on the transfer boat.',
  NULL, NULL
),
(
  3, 'KB-261015-C309', 3, 3, 'overnight',
  DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 2,
  6400.00, 0.00, 6400.00,
  3200.00, 6400.00, 6400.00, 0.00,
  'paid', 'completed', NULL, 'Quiet mooring requested.',
  1, DATE_SUB(NOW(), INTERVAL 16 DAY)
)
ON DUPLICATE KEY UPDATE
  `check_in` = VALUES(`check_in`),
  `check_out` = VALUES(`check_out`),
  `hold_expires_at` = VALUES(`hold_expires_at`),
  `status` = VALUES(`status`),
  `amount_paid` = VALUES(`amount_paid`),
  `balance` = VALUES(`balance`),
  `payment_status` = VALUES(`payment_status`);

INSERT INTO `reservation_activities` (`id`, `reservation_id`, `activity_id`, `quantity`, `unit_price`, `subtotal`, `scheduled_date`, `scheduled_time`) VALUES
(1, 1, 1, 1, 750.00, 750.00, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '08:00:00'),
(2, 1, 2, 1, 950.00, 950.00, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '14:00:00'),
(3, 2, 3, 1, 1400.00, 1400.00, DATE_ADD(CURDATE(), INTERVAL 13 DAY), '16:30:00')
ON DUPLICATE KEY UPDATE
  `scheduled_date` = VALUES(`scheduled_date`),
  `scheduled_time` = VALUES(`scheduled_time`),
  `subtotal` = VALUES(`subtotal`);

INSERT INTO `reservation_status_history` (`id`, `reservation_id`, `from_status`, `to_status`, `changed_by`, `notes`) VALUES
(1, 1, NULL, 'pending', 3, 'Reservation submitted by guest.'),
(2, 1, 'pending', 'confirmed', 1, '50% GCash down payment verified.'),
(3, 2, NULL, 'pending', 4, 'Reservation submitted; awaiting down payment verification.'),
(4, 3, 'checked_in', 'completed', 2, 'Guest checked out smoothly.')
ON DUPLICATE KEY UPDATE `notes` = VALUES(`notes`);

-- ============================================================
-- 4. LIFEGUARD TRAINEE ENROLLMENTS, ASSESSMENTS & CERTIFICATES
-- ============================================================
INSERT INTO `trainee_enrollments` (
  `id`, `reference_code`, `user_id`, `schedule_id`, `enrollment_date`,
  `status`, `payment_status`, `amount_paid`, `progress_notes`,
  `final_grade`, `certificate_issued`, `approved_by`, `approved_at`, `completed_at`
) VALUES
(
  1, 'TRN-2611-001', 5, 1, CURDATE(),
  'approved', 'paid', 12500.00, 'Passed 300m pre-assessment swim in 5m 40s. Ready for Week 1 open-water drills.',
  NULL, 0, 1, NOW(), NULL
),
(
  2, 'TRN-2611-002', 6, 1, CURDATE(),
  'pending', 'unpaid', 0.00, 'Application submitted; awaiting medical clearance review.',
  NULL, 0, NULL, NULL, NULL
),
(
  3, 'TRN-2611-003', 6, 2, CURDATE(),
  'approved', 'partial', 3900.00, 'Approved for weekend water safety bootcamp.',
  NULL, 0, 1, NOW(), NULL
),
(
  4, 'TRN-2610-004', 5, 3, DATE_SUB(CURDATE(), INTERVAL 32 DAY),
  'completed', 'paid', 9200.00, 'Graduated top of batch in boat-to-water extraction and BLS response.',
  94.50, 1, 1, DATE_SUB(NOW(), INTERVAL 31 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY)
)
ON DUPLICATE KEY UPDATE
  `status` = VALUES(`status`),
  `payment_status` = VALUES(`payment_status`),
  `amount_paid` = VALUES(`amount_paid`);

INSERT INTO `enrollment_assessments` (`id`, `enrollment_id`, `skill_area`, `score`, `max_score`, `passed`, `remarks`, `assessed_by`) VALUES
(1, 4, '400m Timed Lagoon Swim & Treading', 95.00, 100.00, 1, 'Completed 400m in 7m 12s with strong form.', 2),
(2, 4, 'Torpedo Buoy & Active Victim Tow', 92.00, 100.00, 1, 'Clean approach, secure cross-chest carry to floating platform.', 2),
(3, 4, 'CPR / AED & Oxygen Administration', 96.50, 100.00, 1, 'Accurate compression depth and rapid bag-valve-mask seal.', 2)
ON DUPLICATE KEY UPDATE `score` = VALUES(`score`);

INSERT INTO `certificates` (`id`, `enrollment_id`, `certificate_number`, `issued_by`, `issued_at`, `valid_until`, `remarks`) VALUES
(1, 4, 'KB-CERT-2026-0001', 1, DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 722 DAY), 'Certified Coastal Hospitality Safety & BLS Responder — With Distinction')
ON DUPLICATE KEY UPDATE `remarks` = VALUES(`remarks`);

-- ============================================================
-- 5. RESEARCH & THESIS RESERVATIONS
-- ============================================================
INSERT INTO `research_reservations` (
  `id`, `reference_code`, `user_id`, `cottage_id`, `title`, `institution`,
  `adviser_name`, `adviser_email`, `research_type`, `description`,
  `start_date`, `end_date`, `participants_count`, `equipment_needed`,
  `fee`, `amount_paid`, `payment_status`, `status`, `admin_notes`, `approved_by`, `approved_at`
) VALUES
(
  1, 'RES-2611-001', 7, 4,
  'Diel Dissolved Oxygen & Coral Recruitment Monitoring Along Mooring Channel A–D',
  'UP Marine Science Institute', 'Dr. Arturo Gomez', 'agomez@msi.upd.edu.ph', 'field_study',
  'Deployment of four HOBO temperature/light loggers and non-destructive photo-quadrat transects around floating cottage anchor blocks to assess shading effects on juvenile Porites colonies.',
  DATE_ADD(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), 4,
  'Balsa Sinag rinse tank, 12V solar charging port for multi-parameter sonde, outrigger transfer at 06:00 AM.',
  3000.00, 3000.00, 'paid', 'approved',
  'Approved. Coordinate with Lifeguard Instructor Marco for sanctuary buoy access.', 1, NOW()
),
(
  2, 'RES-2611-002', 8, NULL,
  'Seagrass Macroinvertebrate Diversity in Managed Eco-Tourism Lagoons (Undergraduate Thesis)',
  'Silliman University', 'Dr. Elena Pascual', 'researcher1@konekta.test', 'thesis',
  'Visual belt-transect survey of epifaunal invertebrates across three depth zones in the seagrass buffer zone.',
  DATE_ADD(CURDATE(), INTERVAL 16 DAY), DATE_ADD(CURDATE(), INTERVAL 18 DAY), 2,
  'Two sets of snorkel gear, quadrat frames (brought by team), and dry storage locker.',
  1500.00, 0.00, 'unpaid', 'pending',
  NULL, NULL, NULL
)
ON DUPLICATE KEY UPDATE
  `status` = VALUES(`status`),
  `payment_status` = VALUES(`payment_status`);

-- ============================================================
-- 6. UNIFIED PAYMENTS (VERIFIED REAL, PENDING, AND DEMO)
-- ============================================================
INSERT INTO `payments` (
  `id`, `reservation_id`, `enrollment_id`, `research_id`, `user_id`,
  `amount`, `payment_type`, `payment_method`, `is_demo`,
  `reference_number`, `status`, `verified_by`, `verified_at`, `notes`
) VALUES
(1, 1, NULL, NULL, 3, 4650.00, 'down_payment', 'gcash', 0, 'GC-9084127731', 'verified', 1, NOW(), '50% down payment verified against resort GCash ledger.'),
(2, 2, NULL, NULL, 4, 5900.00, 'down_payment', 'bank_transfer', 0, 'BDO-44109823', 'pending', NULL, NULL, 'Uploaded BDO instapay receipt; awaiting admin verification.'),
(3, 3, NULL, NULL, 3, 6400.00, 'full_payment', 'cash', 0, 'OR-2026-0118', 'verified', 1, DATE_SUB(NOW(), INTERVAL 14 DAY), 'Full settlement upon check-in.'),
(4, NULL, 1, NULL, 5, 12500.00, 'full_payment', 'gcash', 0, 'GC-7721904412', 'verified', 1, NOW(), 'Full tuition for Open Water Lifeguard Course.'),
(5, NULL, 3, NULL, 6, 3900.00, 'down_payment', 'demo', 1, 'DEMO-882104', 'verified', 1, NOW(), 'Demo checkout 50% tuition deposit.'),
(6, NULL, 4, NULL, 5, 9200.00, 'full_payment', 'cash', 0, 'OR-2026-0094', 'verified', 1, DATE_SUB(NOW(), INTERVAL 30 DAY), 'Paid at resort office.'),
(7, NULL, NULL, 1, 7, 3000.00, 'full_payment', 'bank_transfer', 0, 'LBP-55301982', 'verified', 1, NOW(), 'UPMSI institutional research facility fee.')
ON DUPLICATE KEY UPDATE
  `status` = VALUES(`status`),
  `amount` = VALUES(`amount`);

-- ============================================================
-- 7. MESSAGE THREADS & MESSAGES
-- ============================================================
INSERT INTO `message_threads` (
  `id`, `subject`, `category`, `client_user_id`, `assigned_to`,
  `reservation_id`, `enrollment_id`, `research_id`, `status`,
  `client_last_read_at`, `staff_last_read_at`, `last_message_at`
) VALUES
(1, 'Boat transfer schedule & vegetarian grill options (KB-261101-A101)', 'reservation', 3, 2, 1, NULL, NULL, 'open', NOW(), NULL, NOW()),
(2, 'Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1', 'training', 5, 2, NULL, 1, NULL, 'open', NOW(), NOW(), NOW()),
(3, 'Early 06:00 AM outrigger dispatch for HOBO logger deployment', 'research', 7, 1, NULL, NULL, 1, 'open', NOW(), NULL, NOW())
ON DUPLICATE KEY UPDATE `last_message_at` = VALUES(`last_message_at`);

INSERT INTO `messages` (`id`, `thread_id`, `sender_id`, `receiver_id`, `subject`, `body`, `parent_id`, `is_read`, `read_at`) VALUES
(1, 1, 3, 1, 'Boat transfer schedule & vegetarian grill options (KB-261101-A101)', 'Good day Kuya Jessie team! We already submitted our 50% GCash deposit for Balsa Amihan. May we request an outrigger pickup from San Vicente pier at 1:30 PM, and can we pre-order fresh grilled fish and ensaladang lato?', NULL, 0, NULL),
(2, 2, 5, 2, 'Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1', 'Coach Marco, I wear EU 42 fins. Should I bring my own rescue whistle and dive mask for Day 1?', NULL, 1, NOW()),
(3, 2, 2, 5, 'Re: Wet-suit & fin sizing for Open Water Rescue Batch OWL-2026-B1', 'Hi Carlo! We have EU 42 bi-fins and torpedo buoys reserved for you on Balsa Sinag. Please bring your own low-volume mask and pealess whistle.', 2, 0, NULL),
(4, 3, 7, 1, 'Early 06:00 AM outrigger dispatch for HOBO logger deployment', 'Hello Admin, our UPMSI field team of 4 will arrive at the main dock at 5:45 AM to catch slack low tide. Is Boatman Totoy available for the transfer to Balsa Sinag?', NULL, 0, NULL)
ON DUPLICATE KEY UPDATE `body` = VALUES(`body`);

-- ============================================================
-- 8. NOTIFICATIONS & ACTIVITY LOGS
-- ============================================================
INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `link`, `is_read`) VALUES
(1, 3, 'reservation', 'Reservation KB-261101-A101 Confirmed', 'Your booking for Balsa Amihan — Sunrise Veranda has been confirmed. Down payment of ₱4,650.00 verified.', '/guest/reservations.php', 0),
(2, 4, 'payment', 'Down Payment Verification Pending', 'We received your BDO transfer details (₱5,900.00) for KB-261105-B204. Our team is verifying your receipt.', '/guest/reservations.php', 0),
(3, 5, 'training', 'Enrollment Approved — OWL-2026-B1', 'Welcome aboard! Your enrollment in Open Water & Lagoon Rescue Lifeguard Course is approved.', '/trainee/enrollments.php', 0),
(4, 7, 'research', 'Research Request RES-2611-001 Approved', 'Your marine field study on Balsa Sinag has been approved. Facility fee verified.', '/researcher/projects.php', 0),
(5, 1, 'payment', 'New Payment Receipt Uploaded', 'Rafael Soriano submitted a ₱5,900.00 Bank Transfer proof for reservation KB-261105-B204.', '/admin/reservations.php', 0)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`) VALUES
(1, 1, 'Verified 50% GCash down payment and confirmed reservation', 'reservations', 1, '{"status":"pending"}', '{"status":"confirmed","amount_paid":4650}', '127.0.0.1'),
(2, 1, 'Approved trainee enrollment for OWL-2026-B1', 'trainee_enrollments', 1, '{"status":"pending"}', '{"status":"approved"}', '127.0.0.1'),
(3, 1, 'Issued certificate KB-CERT-2026-0001', 'certificates', 1, NULL, '{"certificate_number":"KB-CERT-2026-0001"}', '127.0.0.1'),
(4, 1, 'Approved UPMSI coral monitoring research reservation', 'research_reservations', 1, '{"status":"pending"}', '{"status":"approved"}', '127.0.0.1')
ON DUPLICATE KEY UPDATE `action` = VALUES(`action`);

-- ============================================================
-- 9. KUYA JESSIE'S FLOATING HOUSES — REAL BUSINESS INFORMATION
-- ============================================================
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
  ('bank_account_number', '011820038414', 'payment')
ON DUPLICATE KEY UPDATE
  `setting_value` = VALUES(`setting_value`),
  `setting_group` = VALUES(`setting_group`);

INSERT INTO `educational_inquiries` (
  `id`, `reference_code`, `school_name`, `contact_person`, `contact_number`, `email`,
  `participants_count`, `preferred_date`, `program_name`, `purpose_of_visit`,
  `additional_requirements`, `status`
) VALUES
(
  1, 'EDU-261110-SC01', 'Batangas State University - Science High School', 'Prof. Maria Theresa Santos',
  '09175551234', 'mtsantos@g.batstate-u.edu.ph', 45, DATE_ADD(CURDATE(), INTERVAL 20 DAY),
  'Mangrove Ecology & Watershed Science',
  'Field biology immersion for Grade 11 STEM learners covering mangrove appreciation and water quality sampling across Labunusan Mangrove Forest Park.',
  'Requesting 3 certified water safety patrollers and tandem kayaks for student groups.', 'new'
)
ON DUPLICATE KEY UPDATE `school_name` = VALUES(`school_name`);

COMMIT;
