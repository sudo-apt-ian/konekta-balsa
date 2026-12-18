-- ============================================================
-- KONEKTA BALSA — IoT RFID Pier Check-In Migration (MySQL/MariaDB)
-- ============================================================
-- Run this migration once in phpMyAdmin or MySQL CLI.
-- (The PHP RFID endpoints also auto-create these tables if absent.)
-- ============================================================

CREATE TABLE IF NOT EXISTS `rfid_cards` (
  `uid`            VARCHAR(20)  NOT NULL,
  `name`           VARCHAR(16)  NOT NULL DEFAULT '',
  `reservation_id` INT UNSIGNED DEFAULT NULL,
  `registered_by`  INT UNSIGNED DEFAULT NULL,
  `registered_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`uid`),
  INDEX `idx_rfid_cards_res` (`reservation_id`),
  CONSTRAINT `fk_rfid_cards_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rfid_checkins` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device`         VARCHAR(40)     NOT NULL DEFAULT 'esp32-1',
  `uid`            VARCHAR(20)     NOT NULL,
  `name`           VARCHAR(40)     DEFAULT NULL,
  `reservation_id` INT UNSIGNED    DEFAULT NULL,
  `event`          ENUM('check_in','return','denied') NOT NULL,
  `occurred_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `received_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_rfid_checkins_occurred` (`occurred_at` DESC),
  INDEX `idx_rfid_checkins_uid` (`uid`),
  INDEX `idx_rfid_checkins_event` (`event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`)
VALUES
  ('rfid_device_api_key', '0afecad21413fb818bb41f14edde3afe', 'iot'),
  ('rfid_auto_unregister_return', '1', 'iot');
