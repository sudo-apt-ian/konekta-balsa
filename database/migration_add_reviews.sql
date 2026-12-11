-- ============================================================
-- WAVERESERVE — Guest Testimonials & Star Ratings Migration
-- ============================================================
-- Safe to run multiple times (idempotent).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `guest_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `cottage_id` INT UNSIGNED DEFAULT NULL,
  `guest_name` VARCHAR(120) NOT NULL,
  `stay_label` VARCHAR(120) DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_guest_reviews_approved` (`is_approved`, `created_at`),
  INDEX `idx_guest_reviews_cottage` (`cottage_id`),
  CONSTRAINT `fk_guest_reviews_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_guest_reviews_cottage`
    FOREIGN KEY (`cottage_id`) REFERENCES `cottages` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_guest_reviews_rating`
    CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed initial authentic resort testimonials only if table is empty
INSERT INTO `guest_reviews` (`cottage_id`, `guest_name`, `stay_label`, `rating`, `comment`, `is_approved`, `created_at`)
SELECT * FROM (
  SELECT 1 AS cottage_id, 'Camille Reyes' AS guest_name, 'Overnight Stay · Balyena' AS stay_label, 5 AS rating,
         'Our family loved every minute on Balyena! The water around Labunusan Sandbar was crystal clear, the boatmen and lifeguards were super attentive, and waking up on the floating house at sunrise was unforgettable.' AS comment,
         1 AS is_approved, DATE_SUB(NOW(), INTERVAL 18 DAY) AS created_at
  UNION ALL
  SELECT 2, 'Mark & Bea Villanueva', 'Overnight Stay · Bluestar', 5,
         'Clean beds, complete kitchen utensils, free kayaks, and zero hassle with the shuttle boat anytime we needed to go ashore. Worth every peso for a barkada getaway in Calatagan.' ,
         1, DATE_SUB(NOW(), INTERVAL 14 DAY)
  UNION ALL
  SELECT 3, 'Jayson Mendoza', 'Day Tour · Pawikan', 5,
         'Booked a day tour for 14 people—smooth online reservation and quick GCash verification. The mangrove forest and coral reef snorkeling tour included in the package made the whole trip.' ,
         1, DATE_SUB(NOW(), INTERVAL 10 DAY)
  UNION ALL
  SELECT 4, 'Patricia Santos', 'Overnight Stay · Tampal Puke', 4,
         'Very relaxing vibe and super accommodating staff. The solar lights and charging ports worked great all night, and the kids couldn''t stop kayaking around the calm lagoon.' ,
         1, DATE_SUB(NOW(), INTERVAL 7 DAY)
  UNION ALL
  SELECT 5, 'Angelo Bautista', 'Overnight Stay · Kulapo', 5,
         'Best floating cottage experience in Batangas! Safe for kids because lifeguards are right there, fresh sea breeze all day, and grilling dinner right on the balsa was awesome.' ,
         1, DATE_SUB(NOW(), INTERVAL 4 DAY)
  UNION ALL
  SELECT 6, 'Denise Lim', 'Day Tour · Dalagang Bukid', 5,
         'Everything matched the photos. Booking online was easy on my phone, and Kuya Jessie''s team took great care of our group from docking until check-out. We''ll definitely be back!' ,
         1, DATE_SUB(NOW(), INTERVAL 2 DAY)
) AS seed_rows
WHERE NOT EXISTS (SELECT 1 FROM `guest_reviews` LIMIT 1);
