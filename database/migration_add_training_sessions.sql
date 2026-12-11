-- ============================================================
-- WAVERESERVE — Lifeguard Training Sessions Timetable Migration
-- ============================================================
-- Adds day-by-day session schedules for each lifeguard training
-- batch. Safe to import directly into InfinityFree phpMyAdmin.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `training_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `schedule_id` INT UNSIGNED NOT NULL,
  `session_number` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `session_date` DATE NOT NULL,
  `start_time` VARCHAR(20) NOT NULL,
  `end_time` VARCHAR(20) NOT NULL,
  `topic` VARCHAR(160) NOT NULL,
  `location` VARCHAR(160) DEFAULT NULL,
  `focus_type` ENUM('orientation','practical','lecture','assessment') NOT NULL DEFAULT 'practical',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_training_sessions_sched` (`schedule_id`, `session_date`, `session_number`),
  CONSTRAINT `fk_training_sessions_schedule`
    FOREIGN KEY (`schedule_id`) REFERENCES `training_schedules` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed realistic day-by-day sessions for existing active batches (idempotent)
INSERT INTO `training_sessions`
  (`schedule_id`, `session_number`, `session_date`, `start_time`, `end_time`, `topic`, `location`, `focus_type`, `notes`)
SELECT * FROM (
  SELECT 1 AS schedule_id, 1 AS session_number, '2026-11-27' AS session_date, '07:00 AM' AS start_time, '11:30 AM' AS end_time,
         'Orientation, Safety Briefing & 400m Open-Water Swim Test' AS topic,
         'Balsa Sinag Training Platform' AS location, 'orientation' AS focus_type,
         'Bring swimsuit, goggles, rash guard, towel, and medical clearance.' AS notes
  UNION ALL
  SELECT 1, 2, '2026-11-30', '07:00 AM', '11:30 AM',
         'Surface Dives, Rescue Tube Tows & Rip Current Navigation',
         'East Channel Open-Water Zone', 'practical',
         'Fins and rescue tubes provided on site; hydrate before arrival.'
  UNION ALL
  SELECT 1, 3, '2026-12-02', '07:00 AM', '11:30 AM',
         'Basic Life Support (BLS), CPR, AED & Spinal Injury Management',
         'Main Dock Covered Training Deck', 'lecture',
         'Bring notebook and pen; manikin practical drills included.'
  UNION ALL
  SELECT 1, 4, '2026-12-04', '07:00 AM', '11:30 AM',
         'Timed Rescue Simulation, Written Exam & Practical Evaluation',
         'Balsa Sinag & East Channel', 'assessment',
         'Final certification evaluation — full attendance required.'
  UNION ALL
  SELECT 2, 1, '2026-12-05', '08:00 AM', '12:00 PM',
         'Water Safety Fundamentals, Treading & Basic Swim Endurance',
         'Shallow Lagoon Sanctuary Zone', 'orientation',
         'Wear comfortable swimwear and reef-safe sunblock.'
  UNION ALL
  SELECT 2, 2, '2026-12-06', '08:00 AM', '12:00 PM',
         'Reach-and-Throw Assists, Lifevest Handling & Buddy Tow Drills',
         'Shallow Lagoon Sanctuary Zone', 'practical',
         'All flotation and rescue gear provided by instructors.'
  UNION ALL
  SELECT 2, 3, '2026-12-12', '08:00 AM', '12:00 PM',
         'First Aid Basics, Emergency Signaling & Marine Hazard Awareness',
         'Main Dock Covered Training Deck', 'lecture',
         'Covers jellyfish stings, heat exhaustion, and emergency calls.'
  UNION ALL
  SELECT 2, 4, '2026-12-13', '08:00 AM', '12:00 PM',
         'Skills Demonstration, Team Rescue Relay & Certificate Awarding',
         'Shallow Lagoon Sanctuary Zone', 'assessment',
         'Final practical check-off and completion ceremony.'
) AS seed_sessions
WHERE NOT EXISTS (SELECT 1 FROM `training_sessions` LIMIT 1)
  AND EXISTS (SELECT 1 FROM `training_schedules` WHERE id = seed_sessions.schedule_id);
